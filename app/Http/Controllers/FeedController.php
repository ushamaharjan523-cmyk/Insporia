<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Pin;
use App\Models\Story;
use App\Models\Tag;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FeedController extends Controller
{
    public function __invoke(Request $request): JsonResponse|View
    {
        return $this->renderFeed($request, 'feed.index');
    }

    public function explore(Request $request): JsonResponse|View
    {
        return $this->renderFeed($request, 'explore.index');
    }

    private function renderFeed(Request $request, string $view): JsonResponse|View
    {
        $viewerId = $request->user()?->id;

        $pins = Pin::query()
            ->active()
            ->with([
                'user:id,name,avatar_path',
                'category:id,name,slug',
                'tags:id,name,slug',
                'likers:id',
                'savedBy:id',
                'collections:id,user_id,name',
            ])
            ->when($viewerId !== null, fn ($query) => $query->with([
                'views' => fn ($views) => $views
                    ->select('id', 'pin_id', 'user_id', 'view_count')
                    ->where('user_id', $viewerId),
            ]))
            ->withCount(['likes', 'savedBy'])
            ->when($viewerId !== null, function ($query) use ($viewerId): void {
                $query->whereDoesntHave(
                    'feedbacks',
                    fn ($feedbacks) => $feedbacks->where('user_id', $viewerId),
                )->where(function ($visiblePins) use ($viewerId): void {
                    $visiblePins->whereNull('max_views_per_user')
                        ->orWhere('user_id', $viewerId)
                        ->orWhereDoesntHave(
                            'views',
                            fn ($views) => $views
                                ->where('user_id', $viewerId)
                                ->whereColumn('pin_views.view_count', '>=', 'pins.max_views_per_user'),
                        );
                });
            })
            ->when($request->filled('q'), function ($query) use ($request): void {
                $term = trim((string) $request->string('q'));
                $query->where(function ($search) use ($term): void {
                    $search->where('title', 'like', "%{$term}%")
                        ->orWhere('description', 'like', "%{$term}%")
                        ->orWhereHas('tags', fn ($tag) => $tag->where('name', 'like', "%{$term}%"));
                });
            })
            ->when($request->filled('category'), fn ($query) => $query->whereHas(
                'category',
                fn ($category) => $category->where('slug', $request->string('category')),
            ))
            ->when($request->filled('tag'), fn ($query) => $query->whereHas(
                'tags',
                fn ($tag) => $tag->where('slug', $request->string('tag')),
            ))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(18)
            ->withQueryString();

        $pins->getCollection()->each(function (Pin $pin) use ($viewerId): void {
            $pin->current_user_view_count = $viewerId === null
                ? 0
                : (int) ($pin->views->first()?->view_count ?? 0);
            $pin->requires_reveal = $pin->max_views_per_user !== null
                && $viewerId !== $pin->user_id;
            $pin->view_locked = $pin->requires_reveal
                && ($viewerId === null || $pin->current_user_view_count >= $pin->max_views_per_user);
            $pin->is_liked = auth()->check()
                ? $pin->likers->contains('id', auth()->id())
                : false;
            $pin->is_saved = auth()->check()
                ? $pin->savedBy->contains('id', auth()->id())
                : false;
            $pin->collection_ids = auth()->check()
                ? $pin->collections
                    ->where('user_id', auth()->id())
                    ->pluck('id')
                    ->values()
                    ->all()
                : [];
        });

        $storyGroups = collect();

        if ($view === 'feed.index' && $viewerId !== null) {
            $activeStories = Story::query()
                ->where('expires_at', '>', now())
                ->with([
                    'user:id,name,avatar_path',
                    'views' => fn ($views) => $views->where('user_id', $viewerId),
                ])
                ->orderBy('created_at')
                ->get();

            $storyGroups = $activeStories
                ->groupBy('user_id')
                ->map(function ($stories) use ($viewerId): array {
                    return [
                        'user' => $stories->first()->user,
                        'stories' => $stories->values(),
                        'is_own' => $stories->first()->user_id === $viewerId,
                        'has_unseen' => $stories->contains(fn (Story $story): bool => $story->views->isEmpty()),
                    ];
                })
                ->sortByDesc('is_own')
                ->values();
        }

        $context = [
            'pins' => $pins,
            'storyGroups' => $storyGroups,
            'categories' => Category::orderBy('name')->get(['id', 'name', 'slug']),
            'tags' => Tag::orderBy('name')->get(['id', 'name', 'slug']),
            'collections' => auth()->check()
                ? auth()->user()->collections()->orderBy('name')->get(['id', 'name'])
                : collect(),
        ];

        if ($request->expectsJson()) {
            $partial = str_contains($view, 'explore')
                ? 'pins._explore-grid-items'
                : 'pins._feed-items';

            return response()->json([
                'html' => view($partial, $context)->render(),
                'has_more' => $pins->hasMorePages(),
                'next_page' => $pins->currentPage() + 1,
                'current_page' => $pins->currentPage(),
            ]);
        }

        return view($view, $context);
    }
}

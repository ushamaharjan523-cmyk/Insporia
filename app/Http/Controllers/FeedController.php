<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Pin;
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
        $pins = Pin::query()
            ->with([
                'user:id,name,avatar_path',
                'category:id,name,slug',
                'tags:id,name,slug',
                'likers:id',
                'savedBy:id',
                'collections:id,user_id,name',
            ])
            ->withCount(['likes', 'savedBy'])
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

        $pins->getCollection()->each(function (Pin $pin): void {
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

        $context = [
            'pins' => $pins,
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

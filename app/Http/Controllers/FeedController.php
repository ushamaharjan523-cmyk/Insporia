<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Pin;
use App\Models\Tag;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FeedController extends Controller
{
    public function __invoke(Request $request): View
    {
        $pins = Pin::query()
            ->with([
                'user:id,name,avatar_path',
                'category:id,name,slug',
                'tags:id,name,slug',
                'likers:id',
                'savedBy:id',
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
        });

        return view('feed.index', [
            'pins' => $pins,
            'categories' => Category::orderBy('name')->get(['id', 'name', 'slug']),
            'tags' => Tag::orderBy('name')->get(['id', 'name', 'slug']),
            'collections' => auth()->check()
                ? auth()->user()->collections()->orderBy('name')->get(['id', 'name'])
                : collect(),
        ]);
    }
}

@extends('layouts.app')

@section('title', 'Insporia Feed')

@section('content')
<div class="mx-auto mb-4 max-w-xl">
    <h1 class="text-2xl font-bold">Discover inspiration</h1>
    <p class="mt-1 text-sm text-[#71717A]">Browse the latest Pins from the community.</p>
</div>

@auth
    @include('stories._bar', ['storyGroups' => $storyGroups])
@endauth

<form method="GET" action="{{ route('feed') }}" class="mx-auto mb-5 flex max-w-xl gap-2 overflow-x-auto pb-1" aria-label="Feed filters">
    <label>
        <span class="sr-only">Category</span>
        <select name="category" class="h-9 rounded-full border border-[#FBCFE8] bg-white px-3 text-sm outline-none">
            <option value="">All categories</option>
            @foreach ($categories as $category)
                <option value="{{ $category->slug }}" @selected(request('category') === $category->slug)>{{ $category->name }}</option>
            @endforeach
        </select>
    </label>
    <label>
        <span class="sr-only">Tag</span>
        <select name="tag" aria-label="Tag" class="h-9 rounded-full border border-[#FBCFE8] bg-white px-3 text-sm outline-none">
            <option value="">All tags</option>
            @foreach ($tags as $tag)
                <option value="{{ $tag->slug }}" @selected(request('tag') === $tag->slug)>{{ $tag->name }}</option>
            @endforeach
        </select>
    </label>
    <input type="search" name="q" value="{{ request('q') }}" placeholder="Keyword" class="h-9 min-w-36 rounded-full border border-[#EFEFEF] bg-white px-4 text-sm outline-none focus:border-[#FBCFE8]">
    <button type="submit" class="h-9 shrink-0 rounded-full bg-[#EC4899] px-4 font-semibold text-white hover:bg-[#DB2777]">Filter</button>
</form>

@if ($pins->isEmpty())
    <div class="mx-auto max-w-xl rounded-2xl border border-dashed border-[#FBCFE8] bg-white px-6 py-16 text-center">
        <h2 class="text-xl font-semibold">No Pins found</h2>
        <p class="mt-2 text-[#71717A]">Try another keyword or clear your filters.</p>
        @auth
            <a href="{{ route('pins.create') }}" class="mt-4 inline-block rounded-full bg-[#EC4899] px-5 py-2.5 font-semibold text-white hover:bg-[#DB2777]">Create the first Pin</a>
        @endauth
    </div>
@else
    <div id="feed-container" data-next-page="{{ $pins->currentPage() + 1 }}" data-has-more="{{ $pins->hasMorePages() ? '1' : '0' }}" class="mx-auto max-w-xl space-y-5">
        @include('pins._feed-items', ['pins' => $pins, 'collections' => $collections])
    </div>
    <div id="feed-load-more" class="mx-auto mt-5 max-w-xl">
        <div id="feed-skeleton" class="hidden space-y-3 rounded-2xl border border-[#EFEFEF] bg-white p-4" aria-label="Loading more Pins">
            <div class="h-10 animate-pulse rounded-full bg-[#FDF2F8]"></div>
            <div class="aspect-[4/3] animate-pulse rounded-xl bg-slate-100"></div>
        </div>
        @if ($pins->hasMorePages())
            <button type="button" id="feed-load-more-button" class="w-full rounded-full border border-[#FBCFE8] bg-white py-2.5 font-semibold text-[#DB2777] hover:bg-[#FDF2F8]">Load more</button>
        @endif
    </div>
@endif

@auth
    @include('stories._viewer')
@endauth
@endsection

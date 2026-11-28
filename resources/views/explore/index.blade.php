@extends('layouts.app')

@section('title', 'Explore - Insporia')

@section('content')
<div class="mx-auto max-w-5xl">
    <div class="mb-5">
        <h1 class="text-2xl font-bold">Explore inspiration</h1>
        <p class="mt-1 text-sm text-[#71717A]">Search and discover visual ideas.</p>
    </div>

    <form method="GET" action="{{ route('explore') }}" class="mb-4 flex gap-2 overflow-x-auto pb-1" aria-label="Explore filters">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Search Pins" class="h-10 min-w-44 flex-1 rounded-full border border-[#EFEFEF] bg-white px-4 text-sm outline-none focus:border-[#FBCFE8]">
        <select name="category" class="h-10 rounded-full border border-[#FBCFE8] bg-white px-3 text-sm">
            <option value="">All categories</option>
            @foreach ($categories as $category)
                <option value="{{ $category->slug }}" @selected(request('category') === $category->slug)>{{ $category->name }}</option>
            @endforeach
        </select>
        <select name="tag" class="h-10 rounded-full border border-[#FBCFE8] bg-white px-3 text-sm">
            <option value="">All tags</option>
            @foreach ($tags as $tag)
                <option value="{{ $tag->slug }}" @selected(request('tag') === $tag->slug)>#{{ $tag->name }}</option>
            @endforeach
        </select>
        <button type="submit" class="h-10 shrink-0 rounded-full bg-[#EC4899] px-5 font-semibold text-white hover:bg-[#DB2777]">Search</button>
    </form>

    @if ($pins->isEmpty())
        <div class="rounded-2xl border border-dashed border-[#FBCFE8] bg-white px-6 py-16 text-center">
            <h2 class="text-xl font-semibold">No inspiration found</h2>
            <p class="mt-2 text-[#71717A]">Try a different search or filter.</p>
        </div>
    @else
        <div id="explore-container" data-next-page="{{ $pins->currentPage() + 1 }}" data-has-more="{{ $pins->hasMorePages() ? '1' : '0' }}" class="grid grid-cols-3 gap-1 sm:gap-2">
            @include('pins._explore-grid-items', ['pins' => $pins])
        </div>
        @if ($pins->hasMorePages())
            <button type="button" id="explore-load-more-button" class="mt-5 w-full rounded-full border border-[#FBCFE8] bg-white py-2.5 font-semibold text-[#DB2777] hover:bg-[#FDF2F8]">Load more</button>
        @endif
    @endif
</div>
@endsection

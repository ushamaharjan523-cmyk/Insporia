@extends('layouts.app')

@section('title', 'Insporia Feed')

@section('content')
<div class="mb-6">
    <h1 class="text-3xl font-bold">Discover inspiration</h1>
    <p class="mt-1 text-slate-600">Browse the latest Pins from the Insporia community.</p>
</div>

<form method="GET" action="{{ route('feed') }}" class="mb-6 grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 md:grid-cols-4">
    <label class="md:col-span-2">
        <span class="sr-only">Keyword</span>
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Search title, description, or tag" class="w-full rounded-lg border border-slate-300 px-3 py-2">
    </label>
    <label>
        <span class="sr-only">Category</span>
        <select name="category" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            <option value="">All categories</option>
            @foreach ($categories as $category)
                <option value="{{ $category->slug }}" @selected(request('category') === $category->slug)>{{ $category->name }}</option>
            @endforeach
        </select>
    </label>
    <div class="flex gap-2">
        <select name="tag" aria-label="Tag" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            <option value="">All tags</option>
            @foreach ($tags as $tag)
                <option value="{{ $tag->slug }}" @selected(request('tag') === $tag->slug)>{{ $tag->name }}</option>
            @endforeach
        </select>
        <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 font-semibold text-white">Filter</button>
    </div>
</form>

@if ($pins->isEmpty())
    <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-16 text-center">
        <h2 class="text-xl font-semibold">No Pins found</h2>
        <p class="mt-2 text-slate-600">Try another keyword or clear your filters.</p>
        @auth
            <a href="{{ route('pins.create') }}" class="mt-4 inline-block rounded-lg bg-indigo-600 px-4 py-2 font-semibold text-white">Create the first Pin</a>
        @endauth
    </div>
@else
    <div class="columns-1 gap-5 sm:columns-2 lg:columns-3">
        @foreach ($pins as $pin)
            @include('pins._card', ['pin' => $pin, 'collections' => $collections])
        @endforeach
    </div>
    <div class="mt-8">{{ $pins->links() }}</div>
@endif
@endsection

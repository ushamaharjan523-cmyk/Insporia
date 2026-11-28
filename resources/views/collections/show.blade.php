@extends('layouts.app')

@section('title', $collection->name.' - Insporia')

@section('content')
<div class="mb-6 flex items-start justify-between gap-4">
    <div>
        <h1 class="text-3xl font-bold">{{ $collection->name }}</h1>
        @if ($collection->description)
            <p class="mt-2 text-slate-600">{{ $collection->description }}</p>
        @endif
    </div>
    <div class="flex gap-2">
        <a href="{{ route('collections.edit', $collection) }}" class="rounded-lg border border-slate-300 px-4 py-2">Rename</a>
        <form method="POST" action="{{ route('collections.destroy', $collection) }}" onsubmit="return confirm('Delete this collection?')">
            @csrf
            @method('DELETE')
            <button type="submit" class="rounded-lg border border-red-300 px-4 py-2 text-red-700">Delete</button>
        </form>
    </div>
</div>

@if ($pins->isEmpty())
    <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-16 text-center">
        <h2 class="text-xl font-semibold">This collection is empty</h2>
        <p class="mt-2 text-slate-600">Browse the feed and add Pins to this collection.</p>
        <a href="{{ route('feed') }}" class="mt-4 inline-block rounded-lg bg-[#EC4899] px-4 py-2 font-semibold text-white hover:bg-[#DB2777]">Browse Pins</a>
    </div>
@else
    <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($pins as $pin)
            <article class="relative overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                @include('pins._card', ['collections' => collect([$collection])])
                <form method="POST" action="{{ route('collections.pins.destroy', [$collection, $pin]) }}" class="absolute right-3 top-3">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="rounded-lg bg-white/95 px-3 py-1 text-sm font-semibold text-red-700 shadow">Remove</button>
                </form>
            </article>
        @endforeach
    </div>
    <div class="mt-8">{{ $pins->links() }}</div>
@endif
@endsection

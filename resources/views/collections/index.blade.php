@extends('layouts.app')

@section('title', 'Collections - Insporia')

@section('content')
<div class="mb-6 flex items-end justify-between">
    <div>
        <h1 class="text-3xl font-bold">My Collections</h1>
        <p class="mt-1 text-slate-600">Organize and revisit your saved inspiration.</p>
    </div>
    <a href="{{ route('collections.create') }}" class="rounded-lg bg-[#EC4899] px-4 py-2 font-semibold text-white hover:bg-[#DB2777]">New Collection</a>
</div>

<div class="grid gap-8 lg:grid-cols-[260px_minmax(0,1fr)]">
    <aside class="rounded-2xl border border-slate-200 bg-white p-4">
        @if ($collections->isEmpty())
            <p class="text-sm text-slate-600">No collections yet.</p>
        @else
            <ul class="space-y-2">
                @foreach ($collections as $collection)
                    <li>
                        <a href="{{ route('collections.show', $collection) }}" class="flex items-center justify-between rounded-lg px-3 py-2 hover:bg-slate-100">
                            <span>{{ $collection->name }}</span>
                            <span class="text-xs text-slate-500">{{ $collection->pins_count }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </aside>
    <section>
        <h2 class="mb-4 text-xl font-bold">Saved Pins</h2>
        @if ($savedPins->isEmpty())
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center text-slate-600">You have not saved any Pins yet.</div>
        @else
            <div class="columns-1 gap-5 sm:columns-2">
                @foreach ($savedPins as $pin)
                    @include('pins._card', ['collections' => $collections])
                @endforeach
            </div>
            <div class="mt-8">{{ $savedPins->links() }}</div>
        @endif
    </section>
</div>
@endsection

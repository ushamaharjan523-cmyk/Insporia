@extends('layouts.app')

@section('title', $pin->title.' - Insporia')

@section('content')
@php
    $imageUrl = str_starts_with($pin->image_path, 'images/')
        ? asset($pin->image_path)
        : Illuminate\Support\Facades\Storage::disk('public')->url($pin->image_path);
    $viewBadge = $currentViewCount > 0
        ? '1 view left'
        : ($pin->max_views_per_user === 1 ? 'View Once' : 'View Twice');
@endphp
<article data-pin-id="{{ $pin->id }}" class="grid overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm lg:grid-cols-[minmax(0,1.5fr)_minmax(300px,.8fr)]">
    <div class="bg-slate-100">
        @if ($requiresReveal)
            <div data-pin-reveal-container class="relative">
                <img data-limited-pin-image src="{{ $imageUrl }}" alt="{{ $pin->title }}" class="max-h-[75vh] w-full scale-105 object-contain blur-xl" onerror="this.onerror=null;this.src='{{ asset('images/pin-placeholder.png') }}';">
                <div data-reveal-overlay class="absolute inset-0 flex flex-col items-center justify-center gap-3 bg-white/40 p-6 text-center backdrop-blur-sm">
                    <span class="rounded-full bg-gradient-to-r from-[#EC4899] to-[#F43F5E] px-4 py-1.5 text-sm font-bold text-white shadow">{{ $viewBadge }}</span>
                    @if ($viewLocked)
                        @if (auth()->check())
                            <span class="font-bold text-[#9F1239]">View limit reached</span>
                        @else
                            <a href="{{ route('login') }}" class="rounded-full bg-[#EC4899] px-5 py-2 font-semibold text-white">Log in to view</a>
                        @endif
                    @elseif (auth()->check())
                        <button type="button" data-pin-reveal data-url="{{ route('pins.view', $pin) }}" class="rounded-full bg-[#EC4899] px-5 py-2 font-semibold text-white hover:bg-[#DB2777]">Tap to View</button>
                    @endif
                </div>
            </div>
        @else
            <img src="{{ $imageUrl }}" alt="{{ $pin->title }}" class="max-h-[75vh] w-full object-contain" onerror="this.onerror=null;this.src='{{ asset('images/pin-placeholder.png') }}';">
        @endif
    </div>
    <div class="p-6">
        <p class="text-sm text-slate-500">Pinned by {{ $pin->user->name }}</p>
        @if ($pin->isExpiring())
            <span class="mt-2 inline-flex rounded-full bg-[#FDF2F8] px-3 py-1 text-xs font-semibold text-[#DB2777]">
                {{ $pin->isExpired() ? 'Expired (24h)' : '24h Pin - '.$pin->expires_at->diffForHumans() }}
            </span>
        @endif
        <h1 class="mt-2 text-3xl font-bold">{{ $pin->title }}</h1>
        @if ($pin->category)
            <a href="{{ route('feed', ['category' => $pin->category->slug]) }}" class="mt-3 inline-block rounded-full bg-slate-100 px-3 py-1 text-sm">{{ $pin->category->name }}</a>
        @endif
        @if ($pin->description)
            <p class="mt-5 whitespace-pre-line text-slate-700">{{ $pin->description }}</p>
        @endif
        @if ($pin->tags->isNotEmpty())
            <div class="mt-5 flex flex-wrap gap-2">
                @foreach ($pin->tags as $tag)
                    <a href="{{ route('feed', ['tag' => $tag->slug]) }}" class="rounded-full border border-[#FBCFE8] bg-[#FDF2F8] px-3 py-1 text-sm text-[#DB2777]">#{{ $tag->name }}</a>
                @endforeach
            </div>
        @endif

        @auth
            <div class="mt-6 flex flex-wrap gap-2">
                <form method="POST" action="{{ route('pins.like', $pin) }}">
                    @csrf
                    <button type="submit" class="rounded-lg border px-4 py-2 {{ $isLiked ? 'border-rose-300 bg-rose-50 text-rose-700' : 'border-slate-300' }}">
                        {{ $isLiked ? 'Liked' : 'Like' }} ({{ $pin->likes_count }})
                    </button>
                </form>
                <form method="POST" action="{{ route('pins.save', $pin) }}">
                    @csrf
                    <button type="submit" class="rounded-lg border px-4 py-2 {{ $isSaved ? 'border-[#FBCFE8] bg-[#FDF2F8] text-[#DB2777]' : 'border-slate-300' }}">
                        {{ $isSaved ? 'Saved' : 'Save' }}
                    </button>
                </form>
            </div>
            @if ($collections->isNotEmpty())
                <form method="POST" action="{{ route('pins.collections.add', $pin) }}" class="mt-4 flex gap-2">
                    @csrf
                    <label for="collection_id" class="sr-only">Collection</label>
                    <select id="collection_id" name="collection_id" class="min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-2">
                        @foreach ($collections as $collection)
                            <option value="{{ $collection->id }}">{{ $collection->name }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="rounded-lg border border-slate-300 px-4 py-2">Add</button>
                </form>
            @endif
            @can('update', $pin)
                <div class="mt-6 flex gap-3 border-t border-slate-200 pt-5">
                    <a href="{{ route('pins.edit', $pin) }}" class="rounded-lg bg-slate-900 px-4 py-2 font-semibold text-white">Edit Pin</a>
                    <form method="POST" action="{{ route('pins.destroy', $pin) }}" onsubmit="return confirm('Delete this Pin?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="rounded-lg border border-red-300 px-4 py-2 font-semibold text-red-700">Delete</button>
                    </form>
                </div>
            @endcan
        @else
            <p class="mt-6 text-sm text-slate-600"><a href="{{ route('login') }}" class="font-semibold text-[#DB2777]">Log in</a> to like, save, or add this Pin to a collection.</p>
        @endauth
    </div>
</article>
@endsection

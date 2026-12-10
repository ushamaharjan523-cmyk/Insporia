@extends('layouts.app')

@section('title', $user->name.' - Insporia')

@section('content')
<div class="mx-auto max-w-5xl">
    <header class="mb-6 flex items-center gap-5 rounded-2xl border border-[#EFEFEF] bg-white p-5">
        @if ($user->avatar_path)
            <img src="{{ Illuminate\Support\Facades\Storage::disk('public')->url($user->avatar_path) }}" alt="{{ $user->name }}" class="h-20 w-20 rounded-full object-cover" onerror="this.style.display='none';this.nextElementSibling?.classList.remove('hidden');">
        @endif
        <span class="h-20 w-20 items-center justify-center rounded-full bg-[#FDF2F8] text-2xl font-bold text-[#DB2777] {{ $user->avatar_path ? 'hidden' : 'flex' }}">{{ strtoupper(substr($user->name, 0, 1)) }}</span>
        <div class="min-w-0 flex-1">
            <h1 class="text-2xl font-bold">{{ $user->name }}</h1>
            @if ($user->bio)<p class="mt-1 text-sm text-[#71717A]">{{ $user->bio }}</p>@endif
            <div class="mt-3 flex gap-5 text-sm"><span><strong>{{ $createdPins->total() }}</strong> Pins</span><span><strong>{{ $savedPins->total() }}</strong> Saved</span><span><strong>{{ $collections->total() }}</strong> Collections</span></div>
        </div>
        <a href="{{ route('profile.interests') }}" class="rounded-full border border-[#FBCFE8] px-4 py-2 text-sm font-semibold text-[#DB2777] hover:bg-[#FDF2F8]">Edit profile</a>
    </header>

    <nav class="mb-4 grid grid-cols-3 border-b border-[#EFEFEF] text-center text-sm font-semibold" aria-label="Profile tabs">
        <a href="{{ route('profile.show', ['tab' => 'created']) }}" class="border-b-2 px-3 py-3 {{ $tab !== 'saved' && $tab !== 'collections' ? 'border-[#EC4899] text-[#DB2777]' : 'border-transparent text-[#71717A]' }}">Created Pins</a>
        <a href="{{ route('profile.show', ['tab' => 'saved']) }}" class="border-b-2 px-3 py-3 {{ $tab === 'saved' ? 'border-[#EC4899] text-[#DB2777]' : 'border-transparent text-[#71717A]' }}">Saved Pins</a>
        <a href="{{ route('profile.show', ['tab' => 'collections']) }}" class="border-b-2 px-3 py-3 {{ $tab === 'collections' ? 'border-[#EC4899] text-[#DB2777]' : 'border-transparent text-[#71717A]' }}">Collections</a>
    </nav>

    @if ($tab === 'saved')
        @if ($savedPins->isEmpty())
            <div class="rounded-2xl border border-dashed border-[#FBCFE8] bg-white px-6 py-16 text-center"><h2 class="font-bold">No saved Pins</h2><a href="{{ route('explore') }}" class="mt-4 inline-block rounded-full bg-[#EC4899] px-5 py-2.5 font-semibold text-white">Explore Pins</a></div>
        @else
            <div class="grid grid-cols-3 gap-1 sm:gap-2">@include('pins._explore-grid-items', ['pins' => $savedPins])</div>
            <div class="mt-5">{{ $savedPins->links() }}</div>
        @endif
    @elseif ($tab === 'collections')
        @if ($collections->isEmpty())
            <div class="rounded-2xl border border-dashed border-[#FBCFE8] bg-white px-6 py-16 text-center"><h2 class="font-bold">No collections yet</h2><a href="{{ route('collections.create') }}" class="mt-4 inline-block rounded-full bg-[#EC4899] px-5 py-2.5 font-semibold text-white">Create collection</a></div>
        @else
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">@foreach ($collections as $collection)<a href="{{ route('collections.show', $collection) }}" class="rounded-2xl border border-[#EFEFEF] bg-white p-4 hover:border-[#FBCFE8]"><strong>{{ $collection->name }}</strong><p class="mt-1 text-sm text-[#71717A]">{{ $collection->pins_count }} Pins</p></a>@endforeach</div>
            <div class="mt-5">{{ $collections->links() }}</div>
        @endif
    @else
        @if ($createdPins->isEmpty())
            <div class="rounded-2xl border border-dashed border-[#FBCFE8] bg-white px-6 py-16 text-center"><h2 class="font-bold">No active Pins</h2><p class="mt-2 text-sm text-[#71717A]">Expired 24-hour Pins are hidden from your profile.</p><a href="{{ route('pins.create') }}" class="mt-4 inline-block rounded-full bg-[#EC4899] px-5 py-2.5 font-semibold text-white">Create your first Pin</a></div>
        @else
            <div class="grid grid-cols-3 gap-1 sm:gap-2">@include('pins._explore-grid-items', ['pins' => $createdPins])</div>
            <div class="mt-5">{{ $createdPins->links() }}</div>
        @endif
    @endif
</div>
@endsection

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('app.name', 'Insporia'))</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#FAFAFA] text-[#18181B] pb-16 md:pb-0">
    <header class="sticky top-0 z-40 border-b border-[#EFEFEF] bg-white/95 backdrop-blur">
        <nav class="mx-auto grid h-16 max-w-6xl grid-cols-[auto_1fr_auto] items-center gap-4 px-4" aria-label="Primary navigation">
            <a href="{{ route('feed') }}" class="text-xl font-black tracking-tight text-[#EC4899]">Insporia</a>
            <form method="GET" action="{{ route('explore') }}" class="mx-auto hidden w-full max-w-md md:block">
                <label class="relative block">
                    <span class="sr-only">Search Insporia</span>
                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-[#71717A]" aria-hidden="true">⌕</span>
                    <input type="search" name="q" value="{{ request('q') }}" placeholder="Search inspiration" class="w-full rounded-full border border-[#EFEFEF] bg-[#FAFAFA] py-2.5 pl-9 pr-4 text-sm outline-none transition focus:border-[#FBCFE8] focus:ring-2 focus:ring-[#FDF2F8]">
                </label>
            </form>
            <div class="hidden items-center gap-1 text-sm md:flex">
                <a href="{{ route('feed') }}" class="rounded-full px-3 py-2 transition hover:bg-[#FDF2F8] hover:text-[#DB2777]">Feed</a>
                <a href="{{ route('explore') }}" class="rounded-full px-3 py-2 transition hover:bg-[#FDF2F8] hover:text-[#DB2777]">Explore</a>
                @auth
                    <a href="{{ route('pins.create') }}" class="ml-1 rounded-full bg-[#EC4899] px-4 py-2 font-semibold text-white transition hover:bg-[#DB2777]">+ Create Pin</a>
                    <a href="{{ route('collections.index') }}" class="rounded-full px-3 py-2 transition hover:bg-[#FDF2F8] hover:text-[#DB2777]">Collections</a>
                    <a href="{{ route('profile.show') }}" class="rounded-full px-3 py-2 transition hover:bg-[#FDF2F8] hover:text-[#DB2777]">Profile</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="rounded-full px-3 py-2 text-[#71717A] transition hover:bg-[#FDF2F8]">Logout</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="rounded-full px-3 py-2 transition hover:bg-[#FDF2F8]">Login</a>
                    <a href="{{ route('register') }}" class="rounded-full bg-[#EC4899] px-4 py-2 font-semibold text-white transition hover:bg-[#DB2777]">Register</a>
                @endauth
            </div>
            <div class="justify-self-end md:hidden">
                @auth
                    <a href="{{ route('profile.show') }}" class="flex h-9 w-9 items-center justify-center rounded-full bg-[#FDF2F8] text-sm font-bold text-[#DB2777]">
                        {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                    </a>
                @else
                    <a href="{{ route('login') }}" class="rounded-full bg-[#EC4899] px-3 py-2 text-sm font-semibold text-white">Login</a>
                @endauth
            </div>
        </nav>
    </header>

    @auth
        <nav class="fixed inset-x-0 bottom-0 z-50 grid grid-cols-5 border-t border-[#EFEFEF] bg-white/95 px-2 py-2 backdrop-blur md:hidden" aria-label="Mobile navigation">
            <a href="{{ route('feed') }}" class="flex flex-col items-center gap-1 text-[11px] text-[#71717A]"><span class="text-xl" aria-hidden="true">⌂</span>Feed</a>
            <a href="{{ route('explore') }}" class="flex flex-col items-center gap-1 text-[11px] text-[#71717A]"><span class="text-xl" aria-hidden="true">⌕</span>Search</a>
            <a href="{{ route('pins.create') }}" class="flex flex-col items-center gap-1 text-[11px] text-[#DB2777]"><span class="-mt-3 flex h-12 w-12 items-center justify-center rounded-full border-4 border-white bg-[#EC4899] text-2xl text-white shadow-lg" aria-hidden="true">+</span>Create</a>
            <a href="{{ route('collections.index') }}" class="flex flex-col items-center gap-1 text-[11px] text-[#71717A]"><span class="text-xl" aria-hidden="true">◇</span>Collections</a>
            <a href="{{ route('profile.show') }}" class="flex flex-col items-center gap-1 text-[11px] text-[#71717A]"><span class="text-xl" aria-hidden="true">○</span>Profile</a>
        </nav>
    @endauth

    <main class="mx-auto max-w-6xl px-3 py-5 md:px-4 md:py-8">
        @if (session('success'))
            <div role="status" class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-emerald-800">
                {{ session('success') }}
            </div>
        @endif
        @if ($errors->any())
            <div role="alert" class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-red-800">
                <ul class="list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        @yield('content')
    </main>
    <div id="toast-container" class="fixed bottom-20 right-4 z-[70] flex w-[min(360px,calc(100vw-2rem))] flex-col gap-2 md:bottom-5" aria-live="polite"></div>
    <div id="collection-modal" class="fixed inset-0 z-[60] hidden items-end justify-center bg-black/40 p-0 md:items-center md:p-4" role="dialog" aria-modal="true" aria-labelledby="collection-modal-title">
        <div class="w-full max-w-md rounded-t-3xl bg-white p-5 shadow-2xl md:rounded-2xl">
            <div class="mb-4 flex items-center justify-between">
                <h2 id="collection-modal-title" class="text-lg font-bold">Save to collection</h2>
                <button type="button" data-close-collection-modal class="h-9 w-9 rounded-full text-xl text-[#71717A] hover:bg-[#FDF2F8]">&times;</button>
            </div>
            <div id="collection-options" class="max-h-64 space-y-2 overflow-y-auto"></div>
            <form id="quick-create-collection" class="mt-4 flex gap-2">
                @csrf
                <label class="sr-only" for="quick_collection_name">Collection name</label>
                <input id="quick_collection_name" name="name" required maxlength="255" placeholder="New collection" class="min-w-0 flex-1 rounded-full border border-[#EFEFEF] px-4 py-2 text-sm outline-none focus:border-[#FBCFE8]">
                <button type="submit" class="rounded-full bg-[#EC4899] px-4 py-2 text-sm font-semibold text-white hover:bg-[#DB2777]">Create</button>
            </form>
        </div>
    </div>
</body>
</html>

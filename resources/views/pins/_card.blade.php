@php
    $imageUrl = str_starts_with($pin->image_path, 'images/')
        ? asset($pin->image_path)
        : Illuminate\Support\Facades\Storage::disk('public')->url($pin->image_path);
    $viewLimit = $pin->max_views_per_user;
    $viewCount = (int) ($pin->current_user_view_count ?? 0);
    $requiresReveal = $pin->requires_reveal
        ?? ($viewLimit !== null && (int) auth()->id() !== (int) $pin->user_id);
    $viewLocked = $pin->view_locked ?? false;
    $viewBadge = $viewCount > 0 ? '1 view left' : ($viewLimit === 1 ? 'View Once' : 'View Twice');
@endphp
<article class="social-pin-card overflow-hidden rounded-2xl border border-[#EFEFEF] bg-white" data-pin-id="{{ $pin->id }}">
    <header class="flex items-center gap-3 px-4 py-3">
        @if ($pin->user->avatar_path)
            <img src="{{ Illuminate\Support\Facades\Storage::disk('public')->url($pin->user->avatar_path) }}" alt="" class="h-10 w-10 rounded-full object-cover" onerror="this.style.display='none';this.nextElementSibling?.classList.remove('hidden');">
        @endif
        <span class="h-10 w-10 items-center justify-center rounded-full bg-[#FDF2F8] text-sm font-bold text-[#DB2777] {{ $pin->user->avatar_path ? 'hidden' : 'flex' }}">{{ strtoupper(substr($pin->user->name, 0, 1)) }}</span>
        <div class="min-w-0 flex-1">
            <p class="truncate font-bold">{{ $pin->user->name }}</p>
            <p class="flex items-center gap-2 text-xs text-[#71717A]">
                @if ($pin->category)<span>{{ $pin->category->name }}</span>@endif
                <time datetime="{{ $pin->created_at->toIso8601String() }}">{{ $pin->created_at->diffForHumans() }}</time>
            </p>
            @if ($pin->isExpiring() && ! $pin->isExpired())
                <span class="mt-1 inline-flex rounded-full bg-[#FDF2F8] px-2 py-0.5 text-[11px] font-semibold text-[#DB2777]">24h Pin · {{ $pin->expires_at->diffForHumans() }}</span>
            @endif
        </div>
        <details class="relative">
            <summary class="cursor-pointer list-none rounded-full px-2 text-xl text-[#71717A] hover:bg-[#FDF2F8]" aria-label="Pin actions">•••</summary>
            <div class="absolute right-0 z-20 mt-1 w-40 rounded-xl border border-[#EFEFEF] bg-white p-1 text-sm shadow-xl">
                <button type="button" data-copy-link="{{ route('pins.show', $pin) }}" class="w-full rounded-lg px-3 py-2 text-left hover:bg-[#FDF2F8]">Copy link</button>
                @auth
                    @can('update', $pin)
                        <a href="{{ route('pins.edit', $pin) }}" class="block rounded-lg px-3 py-2 hover:bg-[#FDF2F8]">Edit Pin</a>
                        <form method="POST" action="{{ route('pins.destroy', $pin) }}" onsubmit="return confirm('Delete this Pin?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="w-full rounded-lg px-3 py-2 text-left text-red-600 hover:bg-red-50">Delete Pin</button>
                        </form>
                    @endcan
                    @if ((int) auth()->id() !== (int) $pin->user_id)
                        <button type="button" data-not-interested data-url="{{ route('pins.not-interested.store', $pin) }}" class="w-full rounded-lg px-3 py-2 text-left text-[#DB2777] hover:bg-[#FDF2F8]">Not Interested</button>
                    @endif
                @endauth
            </div>
        </details>
    </header>
    @if ($requiresReveal)
        <div data-pin-reveal-container class="relative overflow-hidden">
            <a href="{{ route('pins.show', $pin) }}" class="block">
                <img data-limited-pin-image src="{{ $imageUrl }}" alt="{{ $pin->title }}" class="aspect-[4/3] w-full scale-105 object-cover blur-xl" loading="lazy" onerror="this.onerror=null;this.src='{{ asset('images/pin-placeholder.png') }}';">
            </a>
            <div data-reveal-overlay class="absolute inset-0 flex flex-col items-center justify-center gap-3 bg-white/40 p-4 text-center backdrop-blur-sm">
                <span class="rounded-full bg-gradient-to-r from-[#EC4899] to-[#F43F5E] px-3 py-1 text-xs font-bold text-white shadow">{{ $viewBadge }}</span>
                @if ($viewLocked)
                    @if (auth()->check())
                        <span class="font-bold text-[#9F1239]">View limit reached</span>
                    @else
                        <a href="{{ route('login') }}" class="rounded-full bg-[#EC4899] px-4 py-2 text-sm font-bold text-white">Log in to view</a>
                    @endif
                @elseif (auth()->check())
                    <button type="button" data-pin-reveal data-url="{{ route('pins.view', $pin) }}" class="rounded-full bg-[#EC4899] px-4 py-2 text-sm font-bold text-white shadow hover:bg-[#DB2777]">Tap to View</button>
                @else
                    <a href="{{ route('login') }}" class="rounded-full bg-[#EC4899] px-4 py-2 text-sm font-bold text-white">Log in to view</a>
                @endif
            </div>
        </div>
    @else
        <a href="{{ route('pins.show', $pin) }}" class="block">
            <img src="{{ $imageUrl }}" alt="{{ $pin->title }}" class="aspect-[4/3] w-full object-cover" loading="lazy" onerror="this.onerror=null;this.src='{{ asset('images/pin-placeholder.png') }}';">
        </a>
    @endif
    <div class="px-4 pb-4 pt-3">
        @auth
            <div class="mb-3 flex items-center gap-1">
                <form method="POST" action="{{ route('pins.like', $pin) }}" data-like-form>
                    @csrf
                    <button type="submit" class="pin-action like-action flex h-10 items-center gap-1 px-2" data-liked="{{ $pin->is_liked ? '1' : '0' }}" aria-label="{{ $pin->is_liked ? 'Unlike' : 'Like' }} Pin">
                        <span class="heart-icon text-2xl" aria-hidden="true">{{ $pin->is_liked ? '♥' : '♡' }}</span>
                        <span class="like-count text-sm font-semibold">{{ $pin->likes_count }}</span>
                    </button>
                </form>
                <form method="POST" action="{{ route('pins.save', $pin) }}" data-save-form>
                    @csrf
                    <button type="submit" class="pin-action save-action flex h-10 items-center px-2" data-saved="{{ $pin->is_saved ? '1' : '0' }}" aria-label="{{ $pin->is_saved ? 'Unsave' : 'Save' }} Pin">
                        <span class="bookmark-icon text-2xl" aria-hidden="true">{{ $pin->is_saved ? '◆' : '◇' }}</span>
                    </button>
                </form>
                <button type="button" data-open-collection-modal="{{ $pin->id }}" data-collection-ids="{{ implode(',', $pin->collection_ids ?? []) }}" class="pin-action flex h-10 items-center px-2 text-xl" aria-label="Add to collection">＋</button>
                <button type="button" data-copy-link="{{ route('pins.show', $pin) }}" class="pin-action ml-auto flex h-10 items-center px-2 text-xl" aria-label="Copy link">↗</button>
            </div>
        @else
            <a href="{{ route('login') }}" class="mb-3 inline-flex rounded-full border border-[#FBCFE8] px-3 py-1.5 text-sm font-semibold text-[#DB2777]">Login to like or save</a>
        @endauth
        <a href="{{ route('pins.show', $pin) }}" class="font-bold hover:text-[#DB2777]">{{ $pin->title }}</a>
        @if ($pin->description)
            <p class="mt-1 line-clamp-3 text-sm text-[#3F3F46]">{{ $pin->description }}</p>
        @endif
        @if ($pin->tags->isNotEmpty())
            <div class="mt-3 flex flex-wrap gap-2">
                @foreach ($pin->tags as $tag)
                    <a href="{{ route('feed', ['tag' => $tag->slug]) }}" class="rounded-full border border-[#FBCFE8] bg-[#FDF2F8] px-2 py-1 text-xs text-[#DB2777]">#{{ $tag->name }}</a>
                @endforeach
            </div>
        @endif
    </div>
</article>

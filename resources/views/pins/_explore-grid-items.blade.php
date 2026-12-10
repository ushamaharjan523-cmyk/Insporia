@foreach ($pins as $pin)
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
    @if ($requiresReveal)
        <div data-pin-id="{{ $pin->id }}" data-pin-reveal-container class="group relative aspect-square overflow-hidden rounded-xl border border-[#EFEFEF] bg-white">
            <a href="{{ route('pins.show', $pin) }}" class="block h-full w-full">
                <img data-limited-pin-image src="{{ $imageUrl }}" alt="{{ $pin->title }}" class="h-full w-full scale-105 object-cover blur-xl transition duration-300 group-hover:scale-110" loading="lazy" onerror="this.onerror=null;this.src='{{ asset('images/pin-placeholder.png') }}';">
            </a>
            @if ($pin->isExpiring() && ! $pin->isExpired())
                <span class="absolute left-2 top-2 z-10 rounded-full bg-[#FDF2F8]/95 px-2 py-1 text-[10px] font-semibold text-[#DB2777] sm:text-xs">24h Pin · {{ $pin->expires_at->diffForHumans() }}</span>
            @endif
            <div data-reveal-overlay class="absolute inset-0 flex flex-col items-center justify-center gap-2 bg-white/40 p-2 text-center backdrop-blur-sm">
                <span class="rounded-full bg-gradient-to-r from-[#EC4899] to-[#F43F5E] px-2.5 py-1 text-[10px] font-bold text-white shadow sm:text-xs">{{ $viewBadge }}</span>
                @if ($viewLocked)
                    @if (auth()->check())
                        <span class="text-xs font-bold text-[#9F1239]">View limit reached</span>
                    @else
                        <a href="{{ route('login') }}" class="rounded-full bg-[#EC4899] px-3 py-1.5 text-xs font-bold text-white">Log in</a>
                    @endif
                @elseif (auth()->check())
                    <button type="button" data-pin-reveal data-url="{{ route('pins.view', $pin) }}" class="rounded-full bg-[#EC4899] px-3 py-1.5 text-xs font-bold text-white shadow hover:bg-[#DB2777]">Tap to View</button>
                @else
                    <a href="{{ route('login') }}" class="rounded-full bg-[#EC4899] px-3 py-1.5 text-xs font-bold text-white">Log in</a>
                @endif
            </div>
        </div>
    @else
        <a href="{{ route('pins.show', $pin) }}" class="group relative block aspect-square overflow-hidden rounded-xl border border-[#EFEFEF] bg-white" data-pin-id="{{ $pin->id }}">
            <img src="{{ $imageUrl }}" alt="{{ $pin->title }}" class="h-full w-full object-cover transition duration-300 group-hover:scale-[1.02]" loading="lazy" onerror="this.onerror=null;this.src='{{ asset('images/pin-placeholder.png') }}';">
            @if ($pin->isExpiring() && ! $pin->isExpired())
                <span class="absolute left-2 top-2 rounded-full bg-[#FDF2F8]/95 px-2 py-1 text-[10px] font-semibold text-[#DB2777] sm:text-xs">24h Pin · {{ $pin->expires_at->diffForHumans() }}</span>
            @endif
        </a>
    @endif
@endforeach

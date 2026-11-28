@foreach ($pins as $pin)
    @php
        $imageUrl = str_starts_with($pin->image_path, 'images/')
            ? asset($pin->image_path)
            : Illuminate\Support\Facades\Storage::disk('public')->url($pin->image_path);
    @endphp
    <a href="{{ route('pins.show', $pin) }}" class="group block aspect-square overflow-hidden rounded-xl border border-[#EFEFEF] bg-white" data-pin-id="{{ $pin->id }}">
        <img src="{{ $imageUrl }}" alt="{{ $pin->title }}" class="h-full w-full object-cover transition duration-300 group-hover:scale-[1.02]" loading="lazy" onerror="this.onerror=null;this.src='{{ asset('images/pin-placeholder.png') }}';">
    </a>
@endforeach

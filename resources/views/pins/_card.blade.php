@php
    $imageUrl = str_starts_with($pin->image_path, 'images/')
        ? asset($pin->image_path)
        : Illuminate\Support\Facades\Storage::disk('public')->url($pin->image_path);
@endphp
<article class="mb-5 break-inside-avoid overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <a href="{{ route('pins.show', $pin) }}" class="block">
        <img src="{{ $imageUrl }}" alt="{{ $pin->title }}" class="aspect-[4/3] w-full object-cover" onerror="this.onerror=null;this.src='{{ asset('images/pin-placeholder.png') }}';">
    </a>
    <div class="p-4">
        <a href="{{ route('pins.show', $pin) }}" class="text-lg font-bold hover:text-indigo-700">{{ $pin->title }}</a>
        @if ($pin->category)
            <p class="mt-1 text-sm text-slate-500">{{ $pin->category->name }}</p>
        @endif
        @if ($pin->tags->isNotEmpty())
            <div class="mt-3 flex flex-wrap gap-2">
                @foreach ($pin->tags as $tag)
                    <a href="{{ route('feed', ['tag' => $tag->slug]) }}" class="rounded-full bg-slate-100 px-2 py-1 text-xs text-slate-700">#{{ $tag->name }}</a>
                @endforeach
            </div>
        @endif
        @auth
            <div class="mt-4 flex flex-wrap gap-2">
                <form method="POST" action="{{ route('pins.like', $pin) }}">
                    @csrf
                    <button type="submit" class="rounded-lg border px-3 py-1.5 text-sm {{ $pin->is_liked ? 'border-rose-300 bg-rose-50 text-rose-700' : 'border-slate-300' }}">
                        {{ $pin->is_liked ? 'Liked' : 'Like' }} ({{ $pin->likes_count ?? 0 }})
                    </button>
                </form>
                <form method="POST" action="{{ route('pins.save', $pin) }}">
                    @csrf
                    <button type="submit" class="rounded-lg border px-3 py-1.5 text-sm {{ $pin->is_saved ? 'border-indigo-300 bg-indigo-50 text-indigo-700' : 'border-slate-300' }}">
                        {{ $pin->is_saved ? 'Saved' : 'Save' }}
                    </button>
                </form>
            </div>
            @if ($collections->isNotEmpty())
                <form method="POST" action="{{ route('pins.collections.add', $pin) }}" class="mt-3 flex gap-2">
                    @csrf
                    <label class="sr-only" for="collection-{{ $pin->id }}">Collection</label>
                    <select id="collection-{{ $pin->id }}" name="collection_id" class="min-w-0 flex-1 rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
                        @foreach ($collections as $collection)
                            <option value="{{ $collection->id }}">{{ $collection->name }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">Add</button>
                </form>
            @endif
        @endauth
    </div>
</article>

<section class="mx-auto mb-5 max-w-xl rounded-2xl border border-[#EFEFEF] bg-white p-3" aria-label="Stories">
    <div class="flex gap-4 overflow-x-auto pb-1">
        <details class="relative shrink-0">
            <summary class="flex w-16 cursor-pointer list-none flex-col items-center gap-1">
                <span class="flex h-14 w-14 items-center justify-center rounded-full bg-gradient-to-tr from-[#EC4899] to-[#F43F5E] p-0.5">
                    <span class="flex h-full w-full items-center justify-center rounded-full border-2 border-white bg-[#FDF2F8] text-2xl font-light text-[#DB2777]">+</span>
                </span>
                <span class="max-w-16 truncate text-xs font-medium">Your Story</span>
            </summary>
            <form method="POST" action="{{ route('stories.store') }}" enctype="multipart/form-data" data-story-upload-form class="absolute left-0 top-full z-30 mt-2 w-72 rounded-2xl border border-[#EFEFEF] bg-white p-4 shadow-xl">
                @csrf
                <label for="story-image" class="mb-1 block text-sm font-semibold">Story photo</label>
                <input id="story-image" type="file" name="image" accept="image/jpeg,image/png,image/webp" required class="block w-full text-sm text-[#71717A] file:mr-3 file:rounded-full file:border-0 file:bg-[#FDF2F8] file:px-3 file:py-2 file:font-semibold file:text-[#DB2777]">
                <label for="story-caption" class="mb-1 mt-3 block text-sm font-semibold">Caption <span class="font-normal text-[#71717A]">(optional)</span></label>
                <input id="story-caption" type="text" name="caption" maxlength="500" class="w-full rounded-lg border border-[#EFEFEF] px-3 py-2 text-sm outline-none focus:border-[#FBCFE8]">
                <button type="submit" class="mt-3 w-full rounded-full bg-[#EC4899] px-4 py-2 text-sm font-semibold text-white hover:bg-[#DB2777]">Share Story</button>
            </form>
        </details>

        @foreach ($storyGroups as $group)
            @php
                $storyUser = $group['user'];
                $avatarUrl = $storyUser->avatar_path
                    ? Illuminate\Support\Facades\Storage::disk('public')->url($storyUser->avatar_path)
                    : null;
            @endphp
            <button type="button" data-story-open data-story-ids="{{ $group['stories']->pluck('id')->implode(',') }}" class="flex w-16 shrink-0 flex-col items-center gap-1">
                <span class="h-14 w-14 rounded-full p-0.5 {{ $group['has_unseen'] ? 'bg-gradient-to-tr from-[#EC4899] to-[#F43F5E]' : 'bg-gray-300' }}">
                    @if ($avatarUrl)
                        <img src="{{ $avatarUrl }}" alt="" class="h-full w-full rounded-full border-2 border-white object-cover" onerror="this.onerror=null;this.style.display='none';this.nextElementSibling.classList.remove('hidden');">
                        <span class="hidden flex h-full w-full items-center justify-center rounded-full border-2 border-white bg-[#FDF2F8] text-sm font-bold text-[#DB2777]">{{ strtoupper(substr($storyUser->name, 0, 1)) }}</span>
                    @else
                        <span class="flex h-full w-full items-center justify-center rounded-full border-2 border-white bg-[#FDF2F8] text-sm font-bold text-[#DB2777]">{{ strtoupper(substr($storyUser->name, 0, 1)) }}</span>
                    @endif
                </span>
                <span class="max-w-16 truncate text-xs font-medium">{{ $group['is_own'] ? 'Your Story' : $storyUser->name }}</span>
            </button>
        @endforeach
    </div>
</section>

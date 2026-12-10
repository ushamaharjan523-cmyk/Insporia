<div
    id="story-viewer"
    class="fixed inset-0 z-[80] hidden items-center justify-center bg-black/95 p-3 text-white"
    role="dialog"
    aria-modal="true"
    aria-label="Story viewer"
    data-story-view-template="{{ route('stories.view', ['story' => '__STORY__']) }}"
    data-story-placeholder="{{ asset('images/pin-placeholder.png') }}"
>
    <div class="relative flex h-full max-h-[850px] w-full max-w-md flex-col overflow-hidden rounded-2xl bg-black">
        <div data-story-progress class="absolute inset-x-3 top-3 z-10 flex gap-1"></div>
        <header class="absolute inset-x-3 top-7 z-10 flex items-center gap-3">
            <span data-story-owner class="min-w-0 flex-1 truncate text-sm font-semibold"></span>
            <button type="button" data-story-delete class="hidden rounded-full bg-white/15 px-3 py-1.5 text-xs font-semibold hover:bg-white/25">Delete</button>
            <button type="button" data-story-close aria-label="Close story viewer" class="h-9 w-9 rounded-full bg-white/15 text-2xl leading-none hover:bg-white/25">&times;</button>
        </header>
        <div class="relative flex min-h-0 flex-1 items-center justify-center">
            <img data-story-image src="" alt="" class="max-h-full max-w-full object-contain">
            <button type="button" data-story-previous aria-label="Previous story" class="absolute inset-y-0 left-0 w-1/3"></button>
            <button type="button" data-story-next aria-label="Next story" class="absolute inset-y-0 right-0 w-2/3"></button>
        </div>
        <p data-story-caption class="min-h-12 px-5 py-3 text-center text-sm"></p>
    </div>
</div>

@extends('layouts.app')
@section('title', 'Tags - Insporia')
@section('content')
<div class="mb-6 flex items-end justify-between"><h1 class="text-3xl font-bold">Tags</h1><a href="{{ route('tags.create') }}" class="rounded-lg bg-[#EC4899] px-4 py-2 font-semibold text-white hover:bg-[#DB2777]">New Tag</a></div>
<div class="rounded-2xl border border-slate-200 bg-white p-4">
    @if ($tags->isEmpty())
        <p class="py-8 text-center text-slate-600">No tags yet.</p>
    @else
        <div class="grid gap-3 sm:grid-cols-2 md:grid-cols-3">
            @foreach ($tags as $tag)
                <div class="flex items-center justify-between rounded-lg border border-slate-200 px-3 py-3">
                    <a href="{{ route('tags.show', $tag) }}" class="font-semibold">#{{ $tag->name }}</a>
                    <span class="text-sm text-slate-500">{{ $tag->pins_count }}</span>
                    <div>
                        <a href="{{ route('tags.edit', $tag) }}" class="mr-2 text-sm font-semibold text-[#DB2777]">Edit</a>
                        <form method="POST" action="{{ route('tags.destroy', $tag) }}" class="inline" onsubmit="return confirm('Delete this tag?')">@csrf @method('DELETE')<button type="submit" class="text-sm font-semibold text-red-700">Delete</button></form>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="mt-4">{{ $tags->links() }}</div>
    @endif
</div>
@endsection

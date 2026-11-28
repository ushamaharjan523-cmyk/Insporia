@extends('layouts.app')

@section('title', 'Edit Pin - Insporia')

@section('content')
<div class="mx-auto max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
    <h1 class="mb-6 text-2xl font-bold">Edit Pin</h1>
    <form method="POST" action="{{ route('pins.update', $pin) }}" enctype="multipart/form-data" class="space-y-5">
        @csrf
        @method('PUT')
        <div data-dropzone class="rounded-2xl border-2 border-dashed border-[#FBCFE8] bg-[#FDF2F8]/40 p-4 text-center">
            <img id="pin-image-preview" src="" alt="New image preview" class="mx-auto mb-3 hidden max-h-72 w-full rounded-xl object-contain">
            <label for="image" class="block cursor-pointer text-sm font-semibold text-[#DB2777]">Replace image or drag a file here</label>
            <input id="image" data-image-input data-image-preview="#pin-image-preview" type="file" name="image" accept=".jpg,.jpeg,.png,.webp" class="sr-only">
        </div>
        <div>
            <label for="title" class="mb-1 block text-sm font-semibold">Title</label>
            <input id="title" type="text" name="title" value="{{ old('title', $pin->title) }}" required maxlength="255" class="w-full rounded-lg border border-slate-300 px-3 py-2">
        </div>
        <div>
            <label for="description" class="mb-1 block text-sm font-semibold">Description</label>
            <textarea id="description" name="description" rows="4" class="w-full rounded-lg border border-slate-300 px-3 py-2">{{ old('description', $pin->description) }}</textarea>
        </div>
        <div>
            <label for="category_id" class="mb-1 block text-sm font-semibold">Category</label>
            <select id="category_id" name="category_id" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                <option value="">No category</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((string) old('category_id', $pin->category_id) === (string) $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="tags" class="mb-1 block text-sm font-semibold">Tags</label>
            <input id="tags" data-tag-input data-tag-preview="#pin-tag-preview" type="text" name="tags" value="{{ old('tags', $pin->tags->pluck('name')->implode(', ')) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            <div id="pin-tag-preview" class="mt-3 flex flex-wrap gap-2"></div>
        </div>
        <div class="flex gap-3">
            <button type="submit" class="rounded-lg bg-[#EC4899] px-5 py-2 font-semibold text-white hover:bg-[#DB2777]">Save Changes</button>
            <a href="{{ route('pins.show', $pin) }}" class="rounded-lg border border-slate-300 px-5 py-2 font-semibold">Cancel</a>
        </div>
    </form>
</div>
@endsection

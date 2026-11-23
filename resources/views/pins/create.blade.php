@extends('layouts.app')

@section('title', 'Create Pin - Insporia')

@section('content')
<div class="mx-auto max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
    <h1 class="mb-6 text-2xl font-bold">Create a Pin</h1>
    <form method="POST" action="{{ route('pins.store') }}" enctype="multipart/form-data" class="space-y-5">
        @csrf
        <div>
            <label for="image" class="mb-1 block text-sm font-semibold">Image</label>
            <input id="image" type="file" name="image" accept=".jpg,.jpeg,.png,.webp" required class="block w-full text-sm">
        </div>
        <div>
            <label for="title" class="mb-1 block text-sm font-semibold">Title</label>
            <input id="title" type="text" name="title" value="{{ old('title') }}" required maxlength="255" class="w-full rounded-lg border border-slate-300 px-3 py-2">
        </div>
        <div>
            <label for="description" class="mb-1 block text-sm font-semibold">Description</label>
            <textarea id="description" name="description" rows="4" class="w-full rounded-lg border border-slate-300 px-3 py-2">{{ old('description') }}</textarea>
        </div>
        <div>
            <label for="category_id" class="mb-1 block text-sm font-semibold">Category</label>
            <select id="category_id" name="category_id" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                <option value="">No category</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((string) old('category_id') === (string) $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="tags" class="mb-1 block text-sm font-semibold">Tags</label>
            <input id="tags" type="text" name="tags" value="{{ old('tags') }}" placeholder="#minimal, modern, design" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            <p class="mt-1 text-sm text-slate-500">Separate tags with commas, spaces, or # symbols.</p>
        </div>
        <button type="submit" class="rounded-lg bg-indigo-600 px-5 py-2 font-semibold text-white hover:bg-indigo-700">Publish Pin</button>
    </form>
</div>
@endsection

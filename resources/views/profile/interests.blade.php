@extends('layouts.app')

@section('title', 'Profile & Interests - Insporia')

@section('content')
<div class="mx-auto max-w-3xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
    <h1 class="mb-6 text-2xl font-bold">Profile & Interests</h1>
    <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="space-y-5">
        @csrf
        @method('PUT')
        <div>
            <label for="name" class="mb-1 block text-sm font-semibold">Name</label>
            <input id="name" type="text" name="name" value="{{ old('name', auth()->user()->name) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
        </div>
        <div>
            <label for="bio" class="mb-1 block text-sm font-semibold">Bio</label>
            <textarea id="bio" name="bio" rows="4" class="w-full rounded-lg border border-slate-300 px-3 py-2">{{ old('bio', auth()->user()->bio) }}</textarea>
        </div>
        <div>
            <label for="avatar" class="mb-1 block text-sm font-semibold">Avatar</label>
            <input id="avatar" type="file" name="avatar" accept=".jpg,.jpeg,.png,.webp" class="block w-full text-sm">
        </div>
        <fieldset>
            <legend class="mb-3 font-semibold">Interests</legend>
            <div class="grid gap-3 sm:grid-cols-2">
                @foreach ($categories as $category)
                    <label class="flex items-start gap-2 rounded-lg border border-slate-200 p-3">
                        <input type="checkbox" name="interests[]" value="{{ $category->id }}" @checked(in_array($category->id, old('interests', $selected))) class="mt-1 rounded border-slate-300">
                        <span><strong>{{ $category->name }}</strong><br><span class="text-sm text-slate-600">{{ $category->description }}</span></span>
                    </label>
                @endforeach
            </div>
        </fieldset>
        <button type="submit" class="rounded-lg bg-indigo-600 px-5 py-2 font-semibold text-white hover:bg-indigo-700">Save Changes</button>
    </form>
</div>
@endsection

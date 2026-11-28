@extends('layouts.app')

@section('title', 'Create Collection - Insporia')

@section('content')
<div class="mx-auto max-w-xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
    <h1 class="mb-6 text-2xl font-bold">Create Collection</h1>
    <form method="POST" action="{{ route('collections.store') }}" class="space-y-5">
        @csrf
        <div>
            <label for="name" class="mb-1 block text-sm font-semibold">Name</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
        </div>
        <div>
            <label for="description" class="mb-1 block text-sm font-semibold">Description</label>
            <textarea id="description" name="description" rows="4" class="w-full rounded-lg border border-slate-300 px-3 py-2">{{ old('description') }}</textarea>
        </div>
        <button type="submit" class="rounded-lg bg-[#EC4899] px-5 py-2 font-semibold text-white hover:bg-[#DB2777]">Create Collection</button>
    </form>
</div>
@endsection

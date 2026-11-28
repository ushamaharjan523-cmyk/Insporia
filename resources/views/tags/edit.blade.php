@extends('layouts.app')
@section('title', 'Edit Tag - Insporia')
@section('content')
<div class="mx-auto max-w-xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
    <h1 class="mb-6 text-2xl font-bold">Edit Tag</h1>
    <form method="POST" action="{{ route('tags.update', $tag) }}" class="space-y-5">@csrf @method('PUT')
        <div><label for="name" class="mb-1 block text-sm font-semibold">Name</label><input id="name" name="name" value="{{ old('name', $tag->name) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2"></div>
        <button type="submit" class="rounded-lg bg-[#EC4899] px-5 py-2 font-semibold text-white hover:bg-[#DB2777]">Save Changes</button>
    </form>
</div>
@endsection

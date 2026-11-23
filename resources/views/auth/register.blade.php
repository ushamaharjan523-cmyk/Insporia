@extends('layouts.app')

@section('title', 'Register - Insporia')

@section('content')
<div class="mx-auto max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
    <h1 class="mb-2 text-2xl font-bold">Create your Insporia account</h1>
    <p class="mb-6 text-sm text-slate-600">Choose at least one interest to personalize your feed.</p>
    <form method="POST" action="{{ route('register') }}" class="space-y-5">
        @csrf
        <div class="grid gap-4 md:grid-cols-2">
            <label class="block text-sm font-semibold">Name
                <input type="text" name="name" value="{{ old('name') }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
            </label>
            <label class="block text-sm font-semibold">Email
                <input type="email" name="email" value="{{ old('email') }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
            </label>
            <label class="block text-sm font-semibold">Password
                <input type="password" name="password" required minlength="8" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
            </label>
            <label class="block text-sm font-semibold">Confirm Password
                <input type="password" name="password_confirmation" required minlength="8" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
            </label>
        </div>
        <fieldset>
            <legend class="mb-3 font-semibold">Initial interests</legend>
            <div class="grid gap-3 sm:grid-cols-2 md:grid-cols-3">
                @foreach ($categories as $category)
                    <label class="flex items-center gap-2 rounded-lg border border-slate-200 p-3">
                        <input type="checkbox" name="interests[]" value="{{ $category->id }}" @checked(in_array($category->id, old('interests', []))) class="rounded border-slate-300">
                        {{ $category->name }}
                    </label>
                @endforeach
            </div>
        </fieldset>
        <button type="submit" class="w-full rounded-lg bg-indigo-600 px-4 py-2 font-semibold text-white hover:bg-indigo-700">Create Account</button>
    </form>
</div>
@endsection

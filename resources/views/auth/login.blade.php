@extends('layouts.app')

@section('title', 'Login - Insporia')

@section('content')
<div class="mx-auto max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
    <h1 class="mb-6 text-2xl font-bold">Welcome back</h1>
    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf
        <label class="block text-sm font-semibold">Email
            <input type="email" name="email" value="{{ old('email') }}" required autofocus class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
        </label>
        <label class="block text-sm font-semibold">Password
            <input type="password" name="password" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
        </label>
        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="remember" value="1" class="rounded border-slate-300">
            Remember me
        </label>
        <button type="submit" class="w-full rounded-lg bg-indigo-600 px-4 py-2 font-semibold text-white hover:bg-indigo-700">Login</button>
    </form>
    <p class="mt-5 text-sm text-slate-600">New to Insporia? <a href="{{ route('register') }}" class="font-semibold text-indigo-700">Create an account</a></p>
</div>
@endsection

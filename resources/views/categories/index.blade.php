@extends('layouts.app')
@section('title', 'Categories - Insporia')
@section('content')
<div class="mb-6 flex items-end justify-between">
    <h1 class="text-3xl font-bold">Categories</h1>
    <a href="{{ route('categories.create') }}" class="rounded-lg bg-[#EC4899] px-4 py-2 font-semibold text-white hover:bg-[#DB2777]">New Category</a>
</div>
<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
    @if ($categories->isEmpty())
        <p class="p-8 text-center text-slate-600">No categories yet.</p>
    @else
        <table class="w-full text-left">
            <thead class="border-b border-slate-200 text-sm text-slate-500"><tr><th class="px-4 py-3">Name</th><th class="px-4 py-3">Pins</th><th class="px-4 py-3">Actions</th></tr></thead>
            <tbody>
                @foreach ($categories as $category)
                    <tr class="border-b border-slate-100">
                        <td class="px-4 py-3"><a href="{{ route('categories.show', $category) }}" class="font-semibold">{{ $category->name }}</a><p class="text-sm text-slate-500">{{ $category->description }}</p></td>
                        <td class="px-4 py-3">{{ $category->pins_count }}</td>
                        <td class="px-4 py-3"><a href="{{ route('categories.edit', $category) }}" class="mr-3 font-semibold text-[#DB2777]">Edit</a>
                            <form method="POST" action="{{ route('categories.destroy', $category) }}" class="inline" onsubmit="return confirm('Delete this category?')">@csrf @method('DELETE')<button type="submit" class="font-semibold text-red-700">Delete</button></form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="p-4">{{ $categories->links() }}</div>
    @endif
</div>
@endsection

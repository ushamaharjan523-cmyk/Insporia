<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTagRequest;
use App\Http\Requests\UpdateTagRequest;
use App\Models\Tag;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TagController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        return view('tags.index', [
            'tags' => Tag::withCount('pins')->orderBy('name')->paginate(30),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        return view('tags.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreTagRequest $request): RedirectResponse
    {
        $name = Str::lower(trim($request->validated('name')));
        Tag::create(['name' => $name, 'slug' => Str::slug($name)]);

        return redirect()->route('tags.index')->with('success', 'Tag created.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Tag $tag): RedirectResponse
    {
        return redirect()->route('feed', ['tag' => $tag->slug]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Tag $tag): View
    {
        return view('tags.edit', compact('tag'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateTagRequest $request, Tag $tag): RedirectResponse
    {
        $name = Str::lower(trim($request->validated('name')));
        $tag->update(['name' => $name, 'slug' => Str::slug($name)]);

        return redirect()->route('tags.index')->with('success', 'Tag updated.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Tag $tag): RedirectResponse
    {
        $tag->delete();

        return redirect()->route('tags.index')->with('success', 'Tag deleted.');
    }
}

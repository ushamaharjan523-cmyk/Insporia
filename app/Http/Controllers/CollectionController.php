<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCollectionRequest;
use App\Http\Requests\UpdateCollectionRequest;
use App\Models\Collection;
use App\Models\Pin;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CollectionController extends Controller
{
    public function index(Request $request): JsonResponse|View
    {
        $collections = auth()->user()->collections()
            ->withCount('pins')
            ->orderByDesc('updated_at')
            ->get();

        if ($request->expectsJson()) {
            return response()->json([
                'collections' => $collections->map(fn (Collection $collection): array => [
                    'id' => $collection->id,
                    'name' => $collection->name,
                    'pins_count' => $collection->pins_count,
                ]),
            ]);
        }

        $savedPins = auth()->user()->savedPins()
            ->with(['user:id,name', 'category:id,name,slug', 'tags:id,name,slug'])
            ->withCount(['likes', 'savedBy'])
            ->orderByPivot('created_at', 'desc')
            ->paginate(18)
            ->withQueryString();

        return view('collections.index', compact('collections', 'savedPins'));
    }

    public function create(): View
    {
        return view('collections.create');
    }

    public function store(StoreCollectionRequest $request): JsonResponse|RedirectResponse
    {
        $collection = $request->user()->collections()->create($request->validated());

        if ($request->expectsJson()) {
            return response()->json([
                'collection' => [
                    'id' => $collection->id,
                    'name' => $collection->name,
                    'description' => $collection->description,
                ],
            ], 201);
        }

        return redirect()->route('collections.show', $collection)->with('success', 'Collection created.');
    }

    public function show(Collection $collection): View
    {
        Gate::authorize('view', $collection);

        $pins = $collection->pins()
            ->with(['user:id,name', 'category:id,name,slug', 'tags:id,name,slug'])
            ->withCount(['likes', 'savedBy'])
            ->orderByPivot('created_at', 'desc')
            ->paginate(18);

        return view('collections.show', compact('collection', 'pins'));
    }

    public function edit(Collection $collection): View
    {
        Gate::authorize('update', $collection);

        return view('collections.edit', compact('collection'));
    }

    public function update(UpdateCollectionRequest $request, Collection $collection): RedirectResponse
    {
        Gate::authorize('update', $collection);
        $collection->update($request->validated());

        return redirect()->route('collections.show', $collection)->with('success', 'Collection updated.');
    }

    public function destroy(Collection $collection): RedirectResponse
    {
        Gate::authorize('delete', $collection);
        $collection->delete();

        return redirect()->route('collections.index')->with('success', 'Collection deleted.');
    }

    public function addPin(Request $request, Collection $collection, Pin $pin): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $collection);
        $collection->pins()->syncWithoutDetaching([$pin->id]);

        if ($request->expectsJson()) {
            return response()->json([
                'added' => true,
                'pin_id' => $pin->id,
                'collection_id' => $collection->id,
            ]);
        }

        return back()->with('success', 'Pin added to collection.');
    }

    public function removePin(Request $request, Collection $collection, Pin $pin): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $collection);
        $collection->pins()->detach($pin->id);

        if ($request->expectsJson()) {
            return response()->json([
                'removed' => true,
                'pin_id' => $pin->id,
                'collection_id' => $collection->id,
            ]);
        }

        return back()->with('success', 'Pin removed from collection.');
    }
}

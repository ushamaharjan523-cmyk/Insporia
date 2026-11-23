<?php

namespace App\Http\Controllers;

use App\Models\Pin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PinInteractionController extends Controller
{
    public function like(Pin $pin): RedirectResponse
    {
        $relation = auth()->user()->likedPins();

        if ($relation->whereKey($pin->id)->exists()) {
            $relation->detach($pin->id);
        } else {
            $relation->attach($pin->id);
        }

        return back();
    }

    public function save(Pin $pin): RedirectResponse
    {
        $relation = auth()->user()->savedPins();

        if ($relation->whereKey($pin->id)->exists()) {
            $relation->detach($pin->id);
        } else {
            $relation->attach($pin->id);
        }

        return back();
    }

    public function addToCollection(Pin $pin, Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'collection_id' => ['required', 'integer', 'exists:collections,id'],
        ]);

        $collection = auth()->user()->collections()->findOrFail($validated['collection_id']);
        $collection->pins()->syncWithoutDetaching([$pin->id]);

        return back()->with('success', 'Pin added to collection.');
    }
}

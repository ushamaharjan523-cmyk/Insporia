<?php

namespace App\Http\Controllers;

use App\Models\Pin;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PinInteractionController extends Controller
{
    public function like(Request $request, Pin $pin): JsonResponse|RedirectResponse
    {
        $relation = auth()->user()->likedPins();

        if ($relation->whereKey($pin->id)->exists()) {
            $relation->detach($pin->id);
        } else {
            $relation->attach($pin->id);
        }

        if ($request->expectsJson()) {
            $liked = $relation->whereKey($pin->id)->exists();

            return response()->json([
                'liked' => $liked,
                'likes_count' => $pin->likers()->count(),
                'pin_id' => $pin->id,
            ]);
        }

        return back();
    }

    public function save(Request $request, Pin $pin): JsonResponse|RedirectResponse
    {
        $relation = auth()->user()->savedPins();

        if ($relation->whereKey($pin->id)->exists()) {
            $relation->detach($pin->id);
        } else {
            $relation->attach($pin->id);
        }

        if ($request->expectsJson()) {
            $saved = $relation->whereKey($pin->id)->exists();

            return response()->json([
                'saved' => $saved,
                'saves_count' => $pin->savedBy()->count(),
                'pin_id' => $pin->id,
            ]);
        }

        return back();
    }

    public function addToCollection(Pin $pin, Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'collection_id' => ['required', 'integer', 'exists:collections,id'],
        ]);

        $collection = auth()->user()->collections()->findOrFail($validated['collection_id']);
        $collection->pins()->syncWithoutDetaching([$pin->id]);

        if ($request->expectsJson()) {
            return response()->json([
                'added' => true,
                'pin_id' => $pin->id,
                'collection_id' => $collection->id,
                'collection_name' => $collection->name,
            ]);
        }

        return back()->with('success', 'Pin added to collection.');
    }
}

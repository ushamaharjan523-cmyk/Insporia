<?php

namespace App\Http\Controllers;

use App\Models\Pin;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PinFeedbackController extends Controller
{
    public function store(Request $request, Pin $pin): JsonResponse|RedirectResponse
    {
        $request->user()->pinFeedbacks()->firstOrCreate(
            ['pin_id' => $pin->id],
            ['type' => 'not_interested'],
        );

        if ($request->expectsJson()) {
            return response()->json([
                'hidden' => true,
                'pin_id' => $pin->id,
            ]);
        }

        return back();
    }

    public function destroy(Request $request, Pin $pin): JsonResponse|RedirectResponse
    {
        $request->user()->pinFeedbacks()
            ->where('pin_id', $pin->id)
            ->delete();

        if ($request->expectsJson()) {
            return response()->json([
                'hidden' => false,
                'pin_id' => $pin->id,
            ]);
        }

        return back();
    }
}

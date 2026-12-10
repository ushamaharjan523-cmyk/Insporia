<?php

namespace App\Http\Controllers;

use App\Models\Pin;
use App\Models\PinView;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PinViewController extends Controller
{
    public function store(Request $request, Pin $pin): JsonResponse
    {
        $user = $request->user();

        if ($user->id === $pin->user_id || $pin->max_views_per_user === null) {
            return $this->mediaResponse($pin, null, true);
        }

        return DB::transaction(function () use ($pin, $user): JsonResponse {
            $lockedPin = Pin::query()->whereKey($pin->id)->lockForUpdate()->firstOrFail();

            if ($user->id === $lockedPin->user_id || $lockedPin->max_views_per_user === null) {
                return $this->mediaResponse($lockedPin, null, true);
            }

            $view = PinView::query()
                ->where('user_id', $user->id)
                ->where('pin_id', $lockedPin->id)
                ->lockForUpdate()
                ->first();

            if ($view === null) {
                $view = PinView::create([
                    'user_id' => $user->id,
                    'pin_id' => $lockedPin->id,
                    'view_count' => 0,
                ]);
            }

            if ($view->view_count >= $lockedPin->max_views_per_user) {
                return response()->json([
                    'message' => 'View limit reached.',
                    'locked' => true,
                ], 409);
            }

            $view->view_count++;
            $view->last_viewed_at = now();
            $view->save();

            return $this->mediaResponse($lockedPin, $view->view_count, false);
        });
    }

    private function mediaResponse(Pin $pin, ?int $viewCount, bool $unlimited): JsonResponse
    {
        return response()->json([
            'pin_id' => $pin->id,
            'image_url' => Storage::disk('public')->url($pin->image_path),
            'view_count' => $viewCount,
            'views_remaining' => $unlimited
                ? null
                : max(0, $pin->max_views_per_user - $viewCount),
            'unlimited' => $unlimited,
        ]);
    }
}

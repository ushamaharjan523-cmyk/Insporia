<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStoryRequest;
use App\Models\Story;
use App\Models\StoryView;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class StoryController extends Controller
{
    public function store(StoreStoryRequest $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validated();
        $story = Story::create([
            'user_id' => $request->user()->id,
            'image_path' => $request->file('image')->store('stories', 'public'),
            'caption' => $validated['caption'] ?? null,
            'expires_at' => now()->addHours(24),
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'story' => [
                    'id' => $story->id,
                    'image_url' => Storage::disk('public')->url($story->image_path),
                    'caption' => $story->caption,
                    'expires_at' => $story->expires_at->toIso8601String(),
                ],
            ], 201);
        }

        return redirect()->route('feed')->with('success', 'Story shared.');
    }

    public function view(Request $request, Story $story): JsonResponse
    {
        $story = Story::query()
            ->whereKey($story->id)
            ->where('expires_at', '>', now())
            ->with('user:id,name')
            ->firstOrFail();

        StoryView::query()->firstOrCreate(
            [
                'story_id' => $story->id,
                'user_id' => $request->user()->id,
            ],
            ['viewed_at' => now()],
        );

        return response()->json([
            'id' => $story->id,
            'image_url' => Storage::disk('public')->url($story->image_path),
            'caption' => $story->caption,
            'owner_name' => $story->user->name,
            'is_owner' => $request->user()->id === $story->user_id,
            'delete_url' => route('stories.destroy', $story),
        ]);
    }

    public function destroy(Request $request, Story $story): JsonResponse|RedirectResponse
    {
        Gate::authorize('delete', $story);

        $imagePath = $story->image_path;
        $story->delete();

        if (! Story::query()->where('image_path', $imagePath)->exists()) {
            Storage::disk('public')->delete($imagePath);
        }

        if ($request->expectsJson()) {
            return response()->json(['deleted' => true], 200);
        }

        return back()->with('success', 'Story deleted.');
    }
}

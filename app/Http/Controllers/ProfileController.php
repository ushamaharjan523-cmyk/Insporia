<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateProfileRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function interests(): View
    {
        $user = auth()->user();

        return view('profile.interests', [
            'categories' => Category::orderBy('name')->get(['id', 'name', 'description']),
            'selected' => $user->interests()->pluck('categories.id')->all(),
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->fill($request->safe()->except(['avatar', 'interests']));

        if ($request->hasFile('avatar')) {
            $oldAvatar = $user->avatar_path;
            $user->avatar_path = $request->file('avatar')->store('avatars', 'public');

            if ($oldAvatar && str_starts_with($oldAvatar, 'avatars/')) {
                Storage::disk('public')->delete($oldAvatar);
            }
        }

        $user->save();
        $user->interests()->sync($request->validated('interests'));

        return back()->with('success', 'Profile and interests updated.');
    }
}

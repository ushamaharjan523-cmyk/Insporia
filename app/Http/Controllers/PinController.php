<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePinRequest;
use App\Http\Requests\UpdatePinRequest;
use App\Models\Category;
use App\Models\Pin;
use App\Services\PinManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PinController extends Controller
{
    public function index(): RedirectResponse
    {
        return redirect()->route('feed');
    }

    public function create(): View
    {
        return view('pins.create', [
            'categories' => Category::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(StorePinRequest $request, PinManagementService $service): RedirectResponse
    {
        $pin = $service->create($request->validated(), $request->file('image'), $request->user()->id);

        return redirect()->route('pins.show', $pin)->with('success', 'Pin created.');
    }

    public function show(Pin $pin): View
    {
        abort_unless(Gate::allows('view', $pin), 404);

        $pin->load([
            'user:id,name,avatar_path',
            'category:id,name,slug',
            'tags:id,name,slug',
            'likers:id',
            'savedBy:id',
        ]);
        $pin->loadCount(['likes', 'savedBy']);

        $isLiked = auth()->check() && $pin->likers->contains('id', auth()->id());
        $isSaved = auth()->check() && $pin->savedBy->contains('id', auth()->id());
        $isOwner = auth()->id() === $pin->user_id;
        $currentViewCount = auth()->check()
            ? (int) ($pin->views()->where('user_id', auth()->id())->value('view_count') ?? 0)
            : 0;
        $requiresReveal = $pin->max_views_per_user !== null && ! $isOwner;

        return view('pins.show', [
            'pin' => $pin,
            'isLiked' => $isLiked,
            'isSaved' => $isSaved,
            'requiresReveal' => $requiresReveal,
            'viewLocked' => $requiresReveal && (! auth()->check() || $currentViewCount >= $pin->max_views_per_user),
            'currentViewCount' => $currentViewCount,
            'collections' => auth()->check()
                ? auth()->user()->collections()->orderBy('name')->get(['id', 'name'])
                : collect(),
        ]);
    }

    public function edit(Pin $pin): View
    {
        Gate::authorize('update', $pin);

        return view('pins.edit', [
            'pin' => $pin->load(['category', 'tags']),
            'categories' => Category::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(UpdatePinRequest $request, Pin $pin, PinManagementService $service): RedirectResponse
    {
        Gate::authorize('update', $pin);
        $service->update($pin, $request->validated(), $request->file('image'));

        return redirect()->route('pins.show', $pin)->with('success', 'Pin updated.');
    }

    public function destroy(Pin $pin, PinManagementService $service): RedirectResponse
    {
        Gate::authorize('delete', $pin);
        $service->delete($pin);

        return redirect()->route('feed')->with('success', 'Pin deleted.');
    }
}

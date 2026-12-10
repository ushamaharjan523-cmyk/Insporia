<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CollectionController;
use App\Http\Controllers\FeedController;
use App\Http\Controllers\PinController;
use App\Http\Controllers\PinFeedbackController;
use App\Http\Controllers\PinInteractionController;
use App\Http\Controllers\PinViewController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StoryController;
use App\Http\Controllers\TagController;
use Illuminate\Support\Facades\Route;

Route::get('/', FeedController::class)->name('feed');
Route::get('/feed', FeedController::class)->name('feed.feed');
Route::get('/explore', [FeedController::class, 'explore'])->name('explore');

Route::middleware('guest')->group(function (): void {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware('auth')->group(function (): void {
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::get('/profile/interests', [ProfileController::class, 'interests'])->name('profile.interests');
    Route::put('/profile/interests', [ProfileController::class, 'update'])->name('profile.update');

    Route::resource('pins', PinController::class)->except(['index', 'show']);
    Route::post('/pins/{pin}/like', [PinInteractionController::class, 'like'])->name('pins.like');
    Route::post('/pins/{pin}/save', [PinInteractionController::class, 'save'])->name('pins.save');
    Route::post('/pins/{pin}/collections', [PinInteractionController::class, 'addToCollection'])->name('pins.collections.add');
    Route::post('/pins/{pin}/view', [PinViewController::class, 'store'])->name('pins.view');
    Route::post('/pins/{pin}/not-interested', [PinFeedbackController::class, 'store'])->name('pins.not-interested.store');
    Route::delete('/pins/{pin}/not-interested', [PinFeedbackController::class, 'destroy'])->name('pins.not-interested.destroy');
    Route::post('/stories', [StoryController::class, 'store'])->name('stories.store');
    Route::post('/stories/{story}/view', [StoryController::class, 'view'])->name('stories.view');
    Route::delete('/stories/{story}', [StoryController::class, 'destroy'])->name('stories.destroy');

    Route::resource('collections', CollectionController::class);
    Route::post('/collections/{collection}/pins/{pin}', [CollectionController::class, 'addPin'])
        ->name('collections.pins.store');
    Route::delete('/collections/{collection}/pins/{pin}', [CollectionController::class, 'removePin'])
        ->name('collections.pins.destroy');

    Route::resource('categories', CategoryController::class);
    Route::resource('tags', TagController::class);
});

Route::get('/pins/{pin}', [PinController::class, 'show'])->name('pins.show');

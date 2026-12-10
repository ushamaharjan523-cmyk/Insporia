<?php

use App\Models\Pin;
use App\Models\Story;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('stories:prune', function (): void {
    $expiredStories = Story::query()
        ->where('expires_at', '<=', now())
        ->delete();

    $storedStoryFiles = Storage::disk('public')->allFiles('stories');
    $referencedStoryFiles = $storedStoryFiles === []
        ? []
        : Story::query()->whereIn('image_path', $storedStoryFiles)->pluck('image_path')->all();
    $orphanedStoryFiles = array_values(array_diff($storedStoryFiles, $referencedStoryFiles));

    if ($orphanedStoryFiles !== []) {
        Storage::disk('public')->delete($orphanedStoryFiles);
    }

    $this->info(sprintf(
        'Pruned %d expired stories and %d orphaned files.',
        $expiredStories,
        count($orphanedStoryFiles),
    ));
})->purpose('Delete expired stories and orphaned story files');

Schedule::command('stories:prune')
    ->hourly()
    ->withoutOverlapping();

Artisan::command('pins:prune-expired', function (): void {
    $expiredPins = Pin::query()
        ->whereNotNull('expires_at')
        ->where('expires_at', '<=', now())
        ->get(['id', 'image_path']);
    $imagePaths = $expiredPins->pluck('image_path')
        ->filter(fn (string $imagePath): bool => str_starts_with($imagePath, 'pins/'))
        ->unique()
        ->values()
        ->all();
    $deletedPins = Pin::query()->whereIn('id', $expiredPins->modelKeys())->delete();
    $referencedImagePaths = $imagePaths === []
        ? []
        : Pin::query()->whereIn('image_path', $imagePaths)->pluck('image_path')->all();
    $orphanedImagePaths = array_values(array_diff($imagePaths, $referencedImagePaths));

    if ($orphanedImagePaths !== []) {
        Storage::disk('public')->delete($orphanedImagePaths);
    }

    $this->info(sprintf(
        'Pruned %d expired Pins and %d unused image files.',
        $deletedPins,
        count($orphanedImagePaths),
    ));
})->purpose('Delete expired Pins and unused Pin images');

Schedule::command('pins:prune-expired')
    ->hourly()
    ->withoutOverlapping();

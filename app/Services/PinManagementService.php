<?php

namespace App\Services;

use App\Models\Pin;
use App\Models\Tag;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PinManagementService
{
    public function create(array $data, UploadedFile $image, int $userId): Pin
    {
        return DB::transaction(function () use ($data, $image, $userId): Pin {
            $pin = Pin::create([
                'user_id' => $userId,
                'category_id' => $data['category_id'] ?? null,
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'image_path' => $image->store('pins', 'public'),
            ]);

            $this->syncTags($pin, $data['tags'] ?? null);

            return $pin->load(['user', 'category', 'tags']);
        });
    }

    public function update(Pin $pin, array $data, ?UploadedFile $image = null): Pin
    {
        return DB::transaction(function () use ($pin, $data, $image): Pin {
            $oldImagePath = $pin->image_path;

            if ($image !== null) {
                $pin->image_path = $image->store('pins', 'public');
            }

            $pin->fill([
                'category_id' => $data['category_id'] ?? null,
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
            ]);
            $pin->save();

            $this->syncTags($pin, $data['tags'] ?? null);

            if ($image !== null) {
                $this->deleteImageIfUnreferenced($oldImagePath);
            }

            return $pin->load(['user', 'category', 'tags']);
        });
    }

    public function delete(Pin $pin): void
    {
        $imagePath = $pin->image_path;
        $pin->delete();
        $this->deleteImageIfUnreferenced($imagePath);
    }

    private function syncTags(Pin $pin, ?string $tagInput): void
    {
        $normalizedNames = collect(preg_split('/[,\s#]+/', (string) $tagInput, -1, PREG_SPLIT_NO_EMPTY))
            ->map(fn (string $name): string => Str::lower(trim($name)))
            ->filter()
            ->unique()
            ->take(20);

        $tagIds = $normalizedNames->map(function (string $name): int {
            $slug = Str::slug($name);

            if ($slug === '') {
                return 0;
            }

            $tag = Tag::firstOrCreate(
                ['slug' => $slug],
                ['name' => $name],
            );

            return $tag->id;
        })->filter()->values();

        $pin->tags()->sync($tagIds);
    }

    private function deleteImageIfUnreferenced(string $imagePath): void
    {
        if ($imagePath === '' || str_starts_with($imagePath, 'images/')) {
            return;
        }

        if (! Pin::where('image_path', $imagePath)->exists()) {
            Storage::disk('public')->delete($imagePath);
        }
    }
}

<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Collection;
use App\Models\Pin;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class InsporiaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = [
            User::updateOrCreate(
                ['email' => 'test@example.com'],
                [
                    'name' => 'Test User',
                    'password' => Hash::make('password'),
                    'bio' => 'Curator of modern visual design and photography.',
                ],
            ),
            User::updateOrCreate(
                ['email' => 'aarav@example.com'],
                [
                    'name' => 'Aarav Sharma',
                    'password' => Hash::make('password'),
                    'bio' => 'Architecture and interface designer.',
                ],
            ),
            User::updateOrCreate(
                ['email' => 'maya@example.com'],
                [
                    'name' => 'Maya Patel',
                    'password' => Hash::make('password'),
                    'bio' => 'Illustrator and visual storyteller.',
                ],
            ),
        ];

        $categories = Category::all();

        foreach ($users as $index => $user) {
            $interests = $categories->slice($index, 3);
            $user->interests()->sync($interests->pluck('id'));
        }

        $pinData = [
            ['Modern Concrete Home', 'Clean lines, warm light, and restrained materials.', 'Architecture', ['modern', 'architecture', 'minimal']],
            ['Golden Hour Portrait', 'A soft portrait study with warm natural light.', 'Photography', ['photography', 'editorial', 'inspiration']],
            ['Editorial Serif Identity', 'A refined identity system built around expressive serif typography.', 'Graphic Design', ['typography', 'branding', 'minimal']],
            ['Botanical Illustration', 'Detailed leaves and flowers rendered in a modern palette.', 'Illustration', ['nature', 'colorful', 'inspiration']],
            ['Mobile Travel Dashboard', 'A compact itinerary dashboard for planning trips.', 'UI/UX', ['mobile', 'dashboard', 'modern']],
            ['Monochrome Street Style', 'Layered silhouettes photographed against a city backdrop.', 'Fashion', ['photography', 'editorial', 'modern']],
            ['Quiet Coastal Escape', 'A peaceful coastline viewed just after sunrise.', 'Travel', ['nature', 'photography', 'minimal']],
            ['Forest Texture Study', 'Moss, bark, and layered green textures from the forest floor.', 'Nature', ['nature', 'colorful', 'photography']],
            ['Product Analytics Screen', 'A data-rich dashboard with a clear visual hierarchy.', 'UI/UX', ['dashboard', 'mobile', 'modern']],
            ['Bold Campaign Poster', 'Large typography and geometric shapes in a high-energy poster.', 'Graphic Design', ['typography', 'branding', 'colorful']],
            ['Soft Interior Composition', 'Warm furniture, natural wood, and diffused daylight.', 'Architecture', ['architecture', 'minimal', 'inspiration']],
            ['Paper Cut Illustration', 'A tactile paper landscape assembled in layered colors.', 'Illustration', ['colorful', 'nature', 'inspiration']],
        ];

        foreach ($pinData as $index => [$title, $description, $categoryName, $tagNames]) {
            $category = Category::where('name', $categoryName)->firstOrFail();
            $pin = Pin::updateOrCreate(
                ['title' => $title],
                [
                    'user_id' => $users[$index % count($users)]->id,
                    'category_id' => $category->id,
                    'description' => $description,
                    'image_path' => 'images/pin-placeholder.png',
                ],
            );

            $tagIds = Tag::whereIn('name', $tagNames)->pluck('id');
            $pin->tags()->sync($tagIds);
        }

        $testUser = $users[0];
        $pins = Pin::orderBy('id')->get();

        $testUser->likedPins()->sync($pins->take(4)->pluck('id'));
        $testUser->savedPins()->sync($pins->take(6)->pluck('id'));

        $collection = Collection::updateOrCreate(
            ['user_id' => $testUser->id, 'name' => 'Design Favorites'],
            ['description' => 'A curated collection of interface, identity, and photography ideas.'],
        );
        $collection->pins()->sync($pins->take(5)->pluck('id'));

        $otherCollection = Collection::updateOrCreate(
            ['user_id' => $users[1]->id, 'name' => 'Architecture Studies'],
            ['description' => 'Buildings and interiors worth revisiting.'],
        );
        $otherCollection->pins()->sync(
            $pins->filter(fn (Pin $pin) => $pin->category?->name === 'Architecture')->pluck('id'),
        );
    }
}

<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Collection;
use App\Models\Pin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InsporiaFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_and_select_initial_interests(): void
    {
        $category = Category::create([
            'name' => 'Photography',
            'slug' => 'photography',
            'description' => 'Photography inspiration.',
        ]);

        $response = $this->post('/register', [
            'name' => 'New User',
            'email' => 'new@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'interests' => [$category->id],
        ]);

        $response->assertRedirect(route('feed'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('user_interests', [
            'user_id' => User::where('email', 'new@example.com')->value('id'),
            'category_id' => $category->id,
        ]);
    }

    public function test_owner_can_create_pin_and_sync_normalized_tags(): void
    {
        Storage::fake('public');
        $category = Category::create(['name' => 'Design', 'slug' => 'design']);
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/pins', [
            'title' => 'A modern interface',
            'description' => 'A clean dashboard concept.',
            'category_id' => $category->id,
            'tags' => '#Minimal, modern, MINIMAL dashboard',
            'image' => UploadedFile::fake()->image('interface.jpg', 800, 600),
        ]);

        $pin = Pin::where('title', 'A modern interface')->firstOrFail();
        $response->assertRedirect(route('pins.show', $pin));
        $this->assertNotNull($pin->image_path);
        Storage::disk('public')->assertExists($pin->image_path);
        $this->assertSame(
            ['dashboard', 'minimal', 'modern'],
            $pin->tags()->orderBy('tags.name')->pluck('tags.name')->all(),
        );
    }

    public function test_owner_can_update_pin_and_replace_image(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $category = Category::create(['name' => 'Art', 'slug' => 'art']);
        $oldPath = UploadedFile::fake()->image('old.jpg')->store('pins', 'public');
        $pin = Pin::create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'title' => 'Old title',
            'description' => 'Old description',
            'image_path' => $oldPath,
        ]);

        $response = $this->actingAs($user)->put("/pins/{$pin->id}", [
            'title' => 'New title',
            'description' => 'New description',
            'category_id' => $category->id,
            'tags' => 'illustration, colorful',
            'image' => UploadedFile::fake()->image('new.jpg', 700, 500),
        ]);

        $response->assertRedirect();
        $pin->refresh();
        $this->assertSame('New title', $pin->title);
        $this->assertSame(['colorful', 'illustration'], $pin->tags()->orderBy('tags.name')->pluck('tags.name')->all());
        Storage::disk('public')->assertMissing($oldPath);
    }

    public function test_like_and_save_toggles_are_idempotent(): void
    {
        $user = User::factory()->create();
        $pin = Pin::create([
            'user_id' => $user->id,
            'title' => 'Toggle Pin',
            'description' => null,
            'image_path' => 'images/pin-placeholder.png',
        ]);

        $this->actingAs($user)->post("/pins/{$pin->id}/like")->assertRedirect();
        $this->actingAs($user)->post("/pins/{$pin->id}/like")->assertRedirect();
        $this->assertDatabaseMissing('pin_likes', ['user_id' => $user->id, 'pin_id' => $pin->id]);

        $this->actingAs($user)->post("/pins/{$pin->id}/save")->assertRedirect();
        $this->actingAs($user)->post("/pins/{$pin->id}/save")->assertRedirect();
        $this->assertDatabaseMissing('saved_pins', ['user_id' => $user->id, 'pin_id' => $pin->id]);

        $this->actingAs($user)->post("/pins/{$pin->id}/like")->assertRedirect();
        $this->actingAs($user)->post("/pins/{$pin->id}/save")->assertRedirect();
        $this->assertDatabaseHas('pin_likes', ['user_id' => $user->id, 'pin_id' => $pin->id]);
        $this->assertDatabaseHas('saved_pins', ['user_id' => $user->id, 'pin_id' => $pin->id]);
    }

    public function test_user_can_create_collection_and_assign_pin_without_duplicates(): void
    {
        $user = User::factory()->create();
        $pin = Pin::create([
            'user_id' => $user->id,
            'title' => 'Collected Pin',
            'description' => null,
            'image_path' => 'images/pin-placeholder.png',
        ]);

        $createResponse = $this->actingAs($user)->post('/collections', [
            'name' => 'Favorites',
            'description' => 'My favorite ideas.',
        ]);

        $collection = Collection::where('name', 'Favorites')->firstOrFail();
        $createResponse->assertRedirect(route('collections.show', $collection));

        $this->actingAs($user)->post("/collections/{$collection->id}/pins/{$pin->id}")
            ->assertRedirect();
        $this->actingAs($user)->post("/collections/{$collection->id}/pins/{$pin->id}")
            ->assertRedirect();

        $this->assertSame(1, $collection->pins()->whereKey($pin->id)->count());
        $this->assertDatabaseCount('collection_pin', 1);
    }

    public function test_non_owner_cannot_edit_or_delete_pin(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $pin = Pin::create([
            'user_id' => $owner->id,
            'title' => 'Private owner Pin',
            'description' => null,
            'image_path' => 'images/pin-placeholder.png',
        ]);

        $this->actingAs($other)->get("/pins/{$pin->id}/edit")->assertForbidden();
        $this->actingAs($other)->put("/pins/{$pin->id}", [
            'title' => 'Unauthorized title',
            'description' => null,
        ])->assertForbidden();
        $this->actingAs($other)->delete("/pins/{$pin->id}")->assertForbidden();
        $this->assertModelExists($pin);
    }

    public function test_feed_search_and_category_filters_render_matching_pins(): void
    {
        $user = User::factory()->create();
        $category = Category::create(['name' => 'Photography', 'slug' => 'photography']);
        Pin::create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'title' => 'Mountain sunrise',
            'description' => 'Golden light over a snowy peak.',
            'image_path' => 'images/pin-placeholder.png',
        ]);

        $response = $this->get('/feed?q=mountain&category=photography');

        $response->assertOk();
        $response->assertSee('Mountain sunrise');
    }

    public function test_like_and_save_endpoints_return_json_when_requested(): void
    {
        $user = User::factory()->create();
        $pin = Pin::create([
            'user_id' => $user->id,
            'title' => 'JSON Pin',
            'description' => null,
            'image_path' => 'images/pin-placeholder.png',
        ]);

        $this->actingAs($user)
            ->withHeader('Accept', 'application/json')
            ->post("/pins/{$pin->id}/like")
            ->assertOk()
            ->assertJson(['liked' => true, 'likes_count' => 1, 'pin_id' => $pin->id]);

        $this->actingAs($user)
            ->withHeader('Accept', 'application/json')
            ->post("/pins/{$pin->id}/save")
            ->assertOk()
            ->assertJson(['saved' => true, 'saves_count' => 1, 'pin_id' => $pin->id]);
    }

    public function test_collection_endpoints_return_json_and_keep_unique_membership(): void
    {
        $user = User::factory()->create();
        $pin = Pin::create([
            'user_id' => $user->id,
            'title' => 'Collection JSON Pin',
            'description' => null,
            'image_path' => 'images/pin-placeholder.png',
        ]);

        $createResponse = $this->actingAs($user)
            ->withHeader('Accept', 'application/json')
            ->post('/collections', [
                'name' => 'JSON Collection',
                'description' => 'Created by AJAX.',
            ])
            ->assertCreated()
            ->assertJsonPath('collection.name', 'JSON Collection');

        $collectionId = $createResponse->json('collection.id');

        $this->actingAs($user)
            ->withHeader('Accept', 'application/json')
            ->post("/collections/{$collectionId}/pins/{$pin->id}")
            ->assertOk()
            ->assertJson(['added' => true, 'pin_id' => $pin->id, 'collection_id' => $collectionId]);

        $this->actingAs($user)
            ->withHeader('Accept', 'application/json')
            ->delete("/collections/{$collectionId}/pins/{$pin->id}")
            ->assertOk()
            ->assertJson(['removed' => true, 'pin_id' => $pin->id, 'collection_id' => $collectionId]);

        $this->assertDatabaseMissing('collection_pin', [
            'collection_id' => $collectionId,
            'pin_id' => $pin->id,
        ]);
    }

    public function test_feed_load_more_returns_json_partial_without_search_change(): void
    {
        $user = User::factory()->create();
        $pins = collect();

        for ($index = 1; $index <= 20; $index++) {
            $pins->push(Pin::create([
                'user_id' => $user->id,
                'title' => "Paged Pin {$index}",
                'description' => null,
                'image_path' => 'images/pin-placeholder.png',
            ]));
        }

        $response = $this->withHeader('Accept', 'application/json')
            ->get('/feed?page=2');

        $response->assertOk();
        $response->assertJsonStructure(['html', 'has_more', 'next_page', 'current_page']);
        $response->assertJsonPath('current_page', 2);
    }
}

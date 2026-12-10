<?php

namespace Tests\Feature;

use App\Models\Story;
use App\Models\StoryView;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_story_upload_sets_a_24_hour_expiration_and_stores_the_image(): void
    {
        Storage::fake('public');
        $this->freezeTime();
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->withHeader('Accept', 'application/json')
            ->post(route('stories.store'), [
                'image' => UploadedFile::fake()->image('story.jpg'),
                'caption' => 'A day in color',
            ]);

        $response->assertCreated()
            ->assertJsonPath('story.caption', 'A day in color');

        $story = Story::query()->firstOrFail();
        $this->assertSame(now()->addHours(24)->timestamp, $story->expires_at->timestamp);
        Storage::disk('public')->assertExists($story->image_path);
    }

    public function test_active_story_view_is_recorded_once_and_returns_story_content(): void
    {
        Storage::fake('public');
        $owner = User::factory()->create();
        $viewer = User::factory()->create();
        $imagePath = UploadedFile::fake()->image('active-story.jpg')->store('stories', 'public');
        $story = Story::create([
            'user_id' => $owner->id,
            'image_path' => $imagePath,
            'caption' => 'Still active',
            'expires_at' => now()->addHours(2),
        ]);

        $this->actingAs($viewer)
            ->get(route('feed'))
            ->assertOk()
            ->assertSee('data-story-open', false)
            ->assertSee('bg-gradient-to-tr', false);

        $this->actingAs($viewer)
            ->withHeader('Accept', 'application/json')
            ->post(route('stories.view', $story))
            ->assertOk()
            ->assertJson([
                'id' => $story->id,
                'caption' => 'Still active',
                'owner_name' => $owner->name,
                'is_owner' => false,
            ]);

        $this->actingAs($viewer)
            ->withHeader('Accept', 'application/json')
            ->post(route('stories.view', $story))
            ->assertOk();

        $this->assertSame(1, StoryView::where('story_id', $story->id)->where('user_id', $viewer->id)->count());

        $this->actingAs($viewer)
            ->get(route('feed'), ['Accept' => 'text/html'])
            ->assertSee('bg-gray-300', false);
    }

    public function test_expired_story_cannot_be_viewed_or_rendered_in_the_feed(): void
    {
        $viewer = User::factory()->create();
        $owner = User::factory()->create();
        $story = Story::create([
            'user_id' => $owner->id,
            'image_path' => 'stories/expired.jpg',
            'caption' => 'Expired caption',
            'expires_at' => now()->subSecond(),
        ]);

        $this->actingAs($viewer)
            ->withHeader('Accept', 'application/json')
            ->post(route('stories.view', $story))
            ->assertNotFound();

        $this->actingAs($viewer)->get(route('feed'))
            ->assertOk()
            ->assertDontSee('Expired caption');

        $this->assertDatabaseMissing('story_views', [
            'story_id' => $story->id,
            'user_id' => $viewer->id,
        ]);
    }

    public function test_only_story_owner_can_delete_it_and_its_file(): void
    {
        Storage::fake('public');
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $imagePath = UploadedFile::fake()->image('owned-story.jpg')->store('stories', 'public');
        $story = Story::create([
            'user_id' => $owner->id,
            'image_path' => $imagePath,
            'expires_at' => now()->addHours(24),
        ]);

        $this->actingAs($otherUser)
            ->withHeader('Accept', 'application/json')
            ->delete(route('stories.destroy', $story))
            ->assertForbidden();

        $this->actingAs($owner)
            ->withHeader('Accept', 'application/json')
            ->delete(route('stories.destroy', $story))
            ->assertOk()
            ->assertJson(['deleted' => true]);

        $this->assertDatabaseMissing('stories', ['id' => $story->id]);
        Storage::disk('public')->assertMissing($imagePath);
    }

    public function test_prune_command_removes_expired_story_rows_and_orphaned_files(): void
    {
        Storage::fake('public');
        $owner = User::factory()->create();
        $expiredPath = UploadedFile::fake()->image('expired-story.jpg')->store('stories', 'public');
        $story = Story::create([
            'user_id' => $owner->id,
            'image_path' => $expiredPath,
            'expires_at' => now()->subSecond(),
        ]);
        Storage::disk('public')->put('stories/orphan.jpg', 'orphan');

        Artisan::call('stories:prune');

        $this->assertDatabaseMissing('stories', ['id' => $story->id]);
        Storage::disk('public')->assertMissing($expiredPath);
        Storage::disk('public')->assertMissing('stories/orphan.jpg');
    }
}

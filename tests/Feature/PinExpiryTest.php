<?php

namespace Tests\Feature;

use App\Models\Pin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PinExpiryTest extends TestCase
{
    use RefreshDatabase;

    public function test_pin_creation_defaults_to_permanent_or_expires_after_24_hours(): void
    {
        Storage::fake('public');
        $this->freezeTime();
        $owner = User::factory()->create();

        $this->actingAs($owner)->post(route('pins.store'), [
            'title' => 'Permanent Pin',
            'image' => UploadedFile::fake()->image('permanent.jpg'),
        ])->assertRedirect();

        $permanentPin = Pin::query()->where('title', 'Permanent Pin')->firstOrFail();
        $this->assertNull($permanentPin->expires_at);

        $this->actingAs($owner)->post(route('pins.store'), [
            'title' => '24 Hour Pin',
            'expires_after_24_hours' => '1',
            'image' => UploadedFile::fake()->image('expiring.jpg'),
        ])->assertRedirect();

        $expiringPin = Pin::query()->where('title', '24 Hour Pin')->firstOrFail();
        $this->assertSame(now()->addHours(24)->timestamp, $expiringPin->expires_at->timestamp);
        $this->assertTrue($expiringPin->isExpiring());
        $this->assertFalse($expiringPin->isExpired());
    }

    public function test_active_expiring_pin_is_visible_with_badge_in_feed_explore_and_profile(): void
    {
        $owner = User::factory()->create();
        $viewer = User::factory()->create();
        $pin = $this->createPin($owner, 'Active 24 Hour Pin', now()->addHour());

        $this->actingAs($viewer)
            ->get(route('feed'))
            ->assertOk()
            ->assertSee('Active 24 Hour Pin')
            ->assertSee('24h Pin ·', false);

        $this->actingAs($viewer)
            ->get(route('explore'))
            ->assertOk()
            ->assertSee('Active 24 Hour Pin')
            ->assertSee('24h Pin ·', false);

        $this->actingAs($owner)
            ->get(route('profile.show'))
            ->assertOk()
            ->assertSee('Active 24 Hour Pin')
            ->assertSee($pin->expires_at->diffForHumans());
    }

    public function test_expired_pin_is_hidden_from_feed_explore_profile_and_other_viewers(): void
    {
        $owner = User::factory()->create();
        $viewer = User::factory()->create();
        $expiredPin = $this->createPin($owner, 'Expired 24 Hour Pin', now()->subSecond());
        $viewer->savedPins()->attach($expiredPin->id);

        $this->assertTrue($expiredPin->isExpired());
        $this->assertSame(0, Pin::query()->active()->whereKey($expiredPin->id)->count());

        $this->actingAs($viewer)
            ->get(route('feed'))
            ->assertOk()
            ->assertDontSee('Expired 24 Hour Pin');

        $jsonFeedResponse = $this->actingAs($viewer)
            ->withHeader('Accept', 'application/json')
            ->get(route('feed'));

        $jsonFeedResponse->assertOk()->assertJsonStructure(['html']);
        $this->assertStringNotContainsString('Expired 24 Hour Pin', $jsonFeedResponse->json('html'));

        $this->actingAs($viewer)
            ->get(route('explore'))
            ->assertOk()
            ->assertDontSee('Expired 24 Hour Pin');

        $this->actingAs($viewer)
            ->get(route('profile.show', ['tab' => 'saved']))
            ->assertOk()
            ->assertDontSee('Expired 24 Hour Pin');

        $this->actingAs($owner)
            ->get(route('profile.show'))
            ->assertOk()
            ->assertDontSee('Expired 24 Hour Pin');

        $this->actingAs($viewer)
            ->get(route('pins.show', $expiredPin))
            ->assertNotFound();

        $this->actingAs($owner)
            ->get(route('pins.show', $expiredPin))
            ->assertOk()
            ->assertSee('Expired (24h)');
    }

    public function test_editing_preserves_an_existing_expiry_and_can_change_the_expiry_setting(): void
    {
        $this->freezeTime();
        $owner = User::factory()->create();
        $originalExpiry = now()->addHours(6);
        $expiringPin = $this->createPin($owner, 'Existing Expiry', $originalExpiry);

        $this->actingAs($owner)->put(route('pins.update', $expiringPin), [
            'title' => 'Edited without renewal',
            'expires_after_24_hours' => '1',
        ])->assertRedirect();

        $expiringPin->refresh();
        $this->assertSame($originalExpiry->timestamp, $expiringPin->expires_at->timestamp);

        $permanentPin = $this->createPin($owner, 'Permanent to Expiring', null);

        $this->actingAs($owner)->put(route('pins.update', $permanentPin), [
            'title' => 'Now Expiring',
            'expires_after_24_hours' => '1',
        ])->assertRedirect();

        $permanentPin->refresh();
        $this->assertSame(now()->addHours(24)->timestamp, $permanentPin->expires_at->timestamp);

        $this->actingAs($owner)->put(route('pins.update', $permanentPin), [
            'title' => 'Permanent Again',
            'expires_after_24_hours' => '0',
        ])->assertRedirect();

        $this->assertNull($permanentPin->refresh()->expires_at);
    }

    public function test_prune_command_deletes_expired_pins_and_preserves_shared_images(): void
    {
        Storage::fake('public');
        $owner = User::factory()->create();
        Storage::disk('public')->put('pins/expired.jpg', 'expired');
        Storage::disk('public')->put('pins/shared.jpg', 'shared');
        $expiredPin = $this->createPin($owner, 'Prunable Pin', now()->subSecond(), 'pins/expired.jpg');
        $sharedExpiredPin = $this->createPin($owner, 'Shared Expired Pin', now()->subSecond(), 'pins/shared.jpg');
        $activePin = $this->createPin($owner, 'Active Shared Pin', now()->addHour(), 'pins/shared.jpg');

        Artisan::call('pins:prune-expired');

        $this->assertDatabaseMissing('pins', ['id' => $expiredPin->id]);
        $this->assertDatabaseMissing('pins', ['id' => $sharedExpiredPin->id]);
        $this->assertModelExists($activePin);
        Storage::disk('public')->assertMissing('pins/expired.jpg');
        Storage::disk('public')->assertExists('pins/shared.jpg');
    }

    private function createPin(
        User $owner,
        string $title,
        ?Carbon $expiresAt,
        string $imagePath = 'images/pin-placeholder.png',
    ): Pin {
        return Pin::create([
            'user_id' => $owner->id,
            'title' => $title,
            'image_path' => $imagePath,
            'expires_at' => $expiresAt,
        ]);
    }
}

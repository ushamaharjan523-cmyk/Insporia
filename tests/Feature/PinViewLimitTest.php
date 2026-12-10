<?php

namespace Tests\Feature;

use App\Models\Pin;
use App\Models\PinView;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PinViewLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_limited_pin_preview_requires_an_explicit_reveal(): void
    {
        $owner = User::factory()->create();
        $viewer = User::factory()->create();
        $pin = $this->createPin($owner, 'Preview Pin', 1);

        $this->actingAs($viewer)
            ->get(route('feed'))
            ->assertOk()
            ->assertSee('View Once')
            ->assertSee('Tap to View')
            ->assertSee('blur-xl', false);

        $this->assertDatabaseMissing('pin_views', [
            'user_id' => $viewer->id,
            'pin_id' => $pin->id,
        ]);
    }

    public function test_view_once_pin_locks_after_one_reveal_and_leaves_the_feed(): void
    {
        $owner = User::factory()->create();
        $viewer = User::factory()->create();
        $pin = $this->createPin($owner, 'Once Pin', 1);

        $this->actingAs($viewer)
            ->withHeader('Accept', 'application/json')
            ->post(route('pins.view', $pin))
            ->assertOk()
            ->assertJson([
                'pin_id' => $pin->id,
                'view_count' => 1,
                'views_remaining' => 0,
                'unlimited' => false,
            ]);

        $this->assertDatabaseHas('pin_views', [
            'user_id' => $viewer->id,
            'pin_id' => $pin->id,
            'view_count' => 1,
        ]);

        $this->actingAs($viewer)
            ->withHeader('Accept', 'application/json')
            ->post(route('pins.view', $pin))
            ->assertStatus(409)
            ->assertJson(['message' => 'View limit reached.', 'locked' => true]);

        $this->actingAs($viewer)->get(route('feed'))->assertDontSee('Once Pin');
        $this->actingAs($viewer)->get(route('explore'))->assertDontSee('Once Pin');
        $this->actingAs($viewer)->get(route('pins.show', $pin))->assertSee('View limit reached');
        $this->assertSame(1, PinView::where('user_id', $viewer->id)->where('pin_id', $pin->id)->value('view_count'));

        $anotherViewer = User::factory()->create();
        $this->actingAs($anotherViewer)
            ->withHeader('Accept', 'application/json')
            ->post(route('pins.view', $pin))
            ->assertOk()
            ->assertJsonPath('view_count', 1);
    }

    public function test_view_twice_pin_locks_after_two_reveals(): void
    {
        $owner = User::factory()->create();
        $viewer = User::factory()->create();
        $pin = $this->createPin($owner, 'Twice Pin', 2);

        foreach ([1, 2] as $expectedCount) {
            $this->actingAs($viewer)
                ->withHeader('Accept', 'application/json')
                ->post(route('pins.view', $pin))
                ->assertOk()
                ->assertJsonPath('view_count', $expectedCount);
        }

        $this->actingAs($viewer)
            ->withHeader('Accept', 'application/json')
            ->post(route('pins.view', $pin))
            ->assertStatus(409);

        $this->assertDatabaseHas('pin_views', [
            'user_id' => $viewer->id,
            'pin_id' => $pin->id,
            'view_count' => 2,
        ]);
    }

    public function test_unlimited_pin_reveals_do_not_create_view_records(): void
    {
        $owner = User::factory()->create();
        $viewer = User::factory()->create();
        $pin = $this->createPin($owner, 'Unlimited Pin', null);

        $this->actingAs($viewer)
            ->withHeader('Accept', 'application/json')
            ->post(route('pins.view', $pin))
            ->assertOk()
            ->assertJson(['unlimited' => true, 'view_count' => null]);

        $this->assertDatabaseMissing('pin_views', [
            'user_id' => $viewer->id,
            'pin_id' => $pin->id,
        ]);
    }

    public function test_pin_owner_bypasses_their_view_limit(): void
    {
        $owner = User::factory()->create();
        $pin = $this->createPin($owner, 'Owner Pin', 1);

        $this->actingAs($owner)
            ->withHeader('Accept', 'application/json')
            ->post(route('pins.view', $pin))
            ->assertOk()
            ->assertJson(['unlimited' => true]);

        $this->actingAs($owner)
            ->withHeader('Accept', 'application/json')
            ->post(route('pins.view', $pin))
            ->assertOk();

        $this->assertDatabaseMissing('pin_views', [
            'user_id' => $owner->id,
            'pin_id' => $pin->id,
        ]);
    }

    public function test_unauthenticated_user_is_redirected_from_pin_reveal(): void
    {
        $owner = User::factory()->create();
        $pin = $this->createPin($owner, 'Protected Pin', 1);

        $this->post(route('pins.view', $pin))
            ->assertRedirect(route('login'));
    }

    public function test_owner_can_create_pin_with_view_twice_limit(): void
    {
        Storage::fake('public');
        $owner = User::factory()->create();

        $this->actingAs($owner)->post(route('pins.store'), [
            'title' => 'Twice Limit Create',
            'max_views_per_user' => '2',
            'image' => UploadedFile::fake()->image('twice.jpg'),
        ])->assertRedirect();

        $this->assertDatabaseHas('pins', [
            'user_id' => $owner->id,
            'title' => 'Twice Limit Create',
            'max_views_per_user' => 2,
        ]);
    }

    private function createPin(User $owner, string $title, ?int $maxViews): Pin
    {
        return Pin::create([
            'user_id' => $owner->id,
            'title' => $title,
            'image_path' => 'pins/test-image.jpg',
            'max_views_per_user' => $maxViews,
        ]);
    }
}

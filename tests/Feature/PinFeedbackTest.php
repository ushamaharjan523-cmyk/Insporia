<?php

namespace Tests\Feature;

use App\Models\Pin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PinFeedbackTest extends TestCase
{
    use RefreshDatabase;

    public function test_not_interested_hides_pin_from_feed_and_explore_until_undo(): void
    {
        $owner = User::factory()->create();
        $viewer = User::factory()->create();
        $pin = Pin::create([
            'user_id' => $owner->id,
            'title' => 'Hidden Pin',
            'image_path' => 'images/pin-placeholder.png',
        ]);

        $this->actingAs($viewer)
            ->get(route('feed'))
            ->assertSee('Not Interested');

        $this->actingAs($viewer)
            ->withHeader('Accept', 'application/json')
            ->post(route('pins.not-interested.store', $pin))
            ->assertOk()
            ->assertJson(['hidden' => true, 'pin_id' => $pin->id]);

        $this->actingAs($viewer)
            ->withHeader('Accept', 'application/json')
            ->post(route('pins.not-interested.store', $pin))
            ->assertOk();

        $this->assertDatabaseCount('pin_feedbacks', 1);
        $this->actingAs($viewer)->get(route('feed'))->assertDontSee('Hidden Pin');
        $this->actingAs($viewer)->get(route('explore'))->assertDontSee('Hidden Pin');

        $this->actingAs($viewer)
            ->withHeader('Accept', 'application/json')
            ->delete(route('pins.not-interested.destroy', $pin))
            ->assertOk()
            ->assertJson(['hidden' => false, 'pin_id' => $pin->id]);

        $this->assertDatabaseMissing('pin_feedbacks', [
            'user_id' => $viewer->id,
            'pin_id' => $pin->id,
        ]);
        $this->actingAs($viewer)->get(route('feed'))->assertSee('Hidden Pin');
    }

    public function test_not_interested_feedback_is_scoped_to_the_current_user(): void
    {
        $owner = User::factory()->create();
        $viewer = User::factory()->create();
        $otherViewer = User::factory()->create();
        $pin = Pin::create([
            'user_id' => $owner->id,
            'title' => 'Personal Feedback Pin',
            'image_path' => 'images/pin-placeholder.png',
        ]);

        $this->actingAs($viewer)
            ->withHeader('Accept', 'application/json')
            ->post(route('pins.not-interested.store', $pin))
            ->assertOk();

        $this->actingAs($otherViewer)
            ->get(route('feed'))
            ->assertSee('Personal Feedback Pin');

        $this->actingAs($otherViewer)
            ->withHeader('Accept', 'application/json')
            ->delete(route('pins.not-interested.destroy', $pin))
            ->assertOk();

        $this->assertDatabaseHas('pin_feedbacks', [
            'user_id' => $viewer->id,
            'pin_id' => $pin->id,
        ]);
    }
}

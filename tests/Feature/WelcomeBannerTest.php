<?php

namespace Tests\Feature;

use App\Models\Profile;
use App\Models\User;
use App\Support\Welcome;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WelcomeBannerTest extends TestCase
{
    use RefreshDatabase;

    private function member(?string $photo = null): User
    {
        $user = User::factory()->create(['name' => 'Koussay Ben Ali', 'onboarding_completed_at' => now()]);
        Profile::query()->updateOrCreate(['user_id' => $user->id], ['photo_path' => $photo]);

        return $user->refresh();
    }

    /** @return array<string, mixed> */
    private function entry(string $state): array
    {
        return ['title' => 'Atelier '.$state, 'state' => $state, 'day' => '2030-05-06', 'time' => '18:00', 'url' => '/activites/'.$state];
    }

    public function test_the_feed_greets_the_member_by_first_name(): void
    {
        $welcome = $this->actingAs($this->member())->get('/feed')->assertOk()->viewData('welcome');

        $this->assertSame('Koussay', $welcome['first_name']);
        $this->assertSame(0, $welcome['badges']);
        $this->assertSame(route('profile.show'), $welcome['action']['href']);
    }

    public function test_the_next_action_puts_a_registered_activity_first_then_the_photo_then_open_registrations(): void
    {
        $entries = [$this->entry('open'), $this->entry('registered')];

        $this->assertSame('/activites/registered', Welcome::for($this->member(), $entries, 0)['action']['href']);
        $this->assertSame(route('profile.show'), Welcome::for($this->member(), [$this->entry('open')], 0)['action']['href']);
        $this->assertSame('/activites/open', Welcome::for($this->member('profiles/a.jpg'), [$this->entry('open')], 0)['action']['href']);
        $this->assertSame(route('club.index'), Welcome::for($this->member('profiles/a.jpg'), [$this->entry('closed')], 0)['action']['href']);
    }
}

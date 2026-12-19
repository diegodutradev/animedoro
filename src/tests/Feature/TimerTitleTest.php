<?php

namespace Tests\Feature;

use App\Models\FocusSession;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TimerTitleTest extends TestCase
{
    use RefreshDatabase;

    private const AUTHENTICATED_PAGES = ['/', '/animes', '/dashboard', '/ranking', '/perfil'];

    public function test_running_active_session_is_exposed_on_every_authenticated_page(): void
    {
        $this->travelTo(Carbon::parse('2026-12-16 12:00:00', 'UTC'));

        $user = User::factory()->create();
        $startedAt = now()->subSeconds(30)->startOfSecond();

        FocusSession::create([
            'user_id' => $user->id,
            'started_at' => $startedAt,
            'planned_minutes' => 40,
            'mode' => 'easy',
            'status' => FocusSession::STATUS_IN_PROGRESS,
            'total_paused_seconds' => 120,
        ]);

        $this->actingAs($user);

        foreach (self::AUTHENTICATED_PAGES as $path) {
            $this->get($path)
                ->assertOk()
                ->assertSee('data-focus-active="true"', false)
                ->assertSee('data-focus-started-at="'.$startedAt->toIso8601String().'"', false)
                ->assertSee('data-focus-planned-minutes="40"', false)
                ->assertSee('data-focus-total-paused-seconds="120"', false)
                ->assertSee('data-focus-paused="false"', false)
                ->assertDontSee('data-focus-paused-at=', false);
        }
    }

    public function test_paused_active_session_exposes_paused_at_on_every_authenticated_page(): void
    {
        $this->travelTo(Carbon::parse('2026-12-16 12:00:00', 'UTC'));

        $user = User::factory()->create();
        $pausedAt = now()->subSeconds(10)->startOfSecond();

        FocusSession::create([
            'user_id' => $user->id,
            'started_at' => now()->subMinutes(5),
            'planned_minutes' => 60,
            'mode' => 'hard',
            'status' => FocusSession::STATUS_IN_PROGRESS,
            'paused_at' => $pausedAt,
            'total_paused_seconds' => 45,
        ]);

        $this->actingAs($user);

        foreach (self::AUTHENTICATED_PAGES as $path) {
            $this->get($path)
                ->assertOk()
                ->assertSee('data-focus-active="true"', false)
                ->assertSee('data-focus-paused="true"', false)
                ->assertSee('data-focus-paused-at="'.$pausedAt->toIso8601String().'"', false)
                ->assertSee('data-focus-planned-minutes="60"', false)
                ->assertSee('data-focus-total-paused-seconds="45"', false);
        }
    }

    public function test_only_in_progress_sessions_are_exposed(): void
    {
        $this->travelTo(Carbon::parse('2026-12-16 12:00:00', 'UTC'));

        $user = User::factory()->create();

        FocusSession::create([
            'user_id' => $user->id,
            'started_at' => now()->subMinutes(70),
            'ended_at' => now()->subMinutes(10),
            'planned_minutes' => 60,
            'mode' => 'hard',
            'status' => FocusSession::STATUS_COMPLETED,
        ]);

        FocusSession::create([
            'user_id' => $user->id,
            'started_at' => now()->subMinutes(5),
            'ended_at' => now(),
            'planned_minutes' => 40,
            'mode' => 'easy',
            'status' => FocusSession::STATUS_CANCELLED,
        ]);

        $this->actingAs($user)
            ->get('/animes')
            ->assertOk()
            ->assertDontSee('data-focus-active', false);
    }

    public function test_another_users_active_session_is_not_exposed(): void
    {
        $this->travelTo(Carbon::parse('2026-12-16 12:00:00', 'UTC'));

        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        FocusSession::create([
            'user_id' => $otherUser->id,
            'started_at' => now()->subMinute(),
            'planned_minutes' => 60,
            'mode' => 'hard',
            'status' => FocusSession::STATUS_IN_PROGRESS,
        ]);

        $this->actingAs($user);

        foreach (self::AUTHENTICATED_PAGES as $path) {
            $this->get($path)
                ->assertOk()
                ->assertDontSee('data-focus-active', false);
        }
    }

    public function test_guest_pages_do_not_render_active_focus_state(): void
    {
        foreach (['/', '/login'] as $path) {
            $this->get($path)
                ->assertOk()
                ->assertDontSee('data-focus-active', false);
        }
    }
}

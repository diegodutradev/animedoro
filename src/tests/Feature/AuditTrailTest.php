<?php

namespace Tests\Feature;

use App\Events\DomainActivity;
use App\Listeners\RecordDomainActivity;
use App\Models\Anime;
use App\Models\AuditLog;
use App\Models\FocusSession;
use App\Models\User;
use App\UseCases\Anime\UpdateAnimeStatusUseCase;
use App\UseCases\FocusSession\PauseFocusSessionUseCase;
use App\UseCases\FocusSession\RegisterEpisodeWatchedUseCase;
use App\UseCases\FocusSession\StartFocusSessionUseCase;
use Illuminate\Events\CallQueuedListener;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class AuditTrailTest extends TestCase
{
    use RefreshDatabase;

    public function test_starting_a_focus_session_is_audited(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $session = app(StartFocusSessionUseCase::class)->execute();

        $entry = AuditLog::sole();

        $this->assertSame($user->id, $entry->user_id);
        $this->assertSame('focus_session.started', $entry->event);
        $this->assertSame($session->getMorphClass(), $entry->subject_type);
        $this->assertSame($session->id, $entry->subject_id);
        $this->assertSame($session->planned_minutes, $entry->properties['planned_minutes']);
        $this->assertSame('hard', $entry->properties['mode']);
    }

    public function test_claiming_a_reward_is_audited_with_the_episode(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $anime = Anime::factory()->create([
            'user_id' => $user->id,
            'current_episode' => 2,
            'total_episodes' => 12,
            'status' => Anime::STATUS_WATCHING,
        ]);

        $session = FocusSession::create([
            'user_id' => $user->id,
            'started_at' => now()->subHour(),
            'ended_at' => now(),
            'planned_minutes' => 60,
            'status' => FocusSession::STATUS_COMPLETED,
        ]);

        app(RegisterEpisodeWatchedUseCase::class)->execute($session->id, $anime->id, 3);

        $entry = AuditLog::where('event', 'reward.claimed')->sole();

        $this->assertSame($user->id, $entry->user_id);
        $this->assertSame($anime->id, $entry->properties['anime_id']);
        $this->assertSame(3, $entry->properties['episode']);
        $this->assertSame(3, $entry->properties['current_episode']);
    }

    public function test_anime_status_changes_are_audited_with_before_and_after(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $anime = Anime::factory()->create([
            'user_id' => $user->id,
            'status' => Anime::STATUS_WATCHING,
            'current_episode' => 4,
            'total_episodes' => 12,
        ]);

        app(UpdateAnimeStatusUseCase::class)->execute($anime->id, Anime::STATUS_DROPPED);

        $entry = AuditLog::where('event', 'anime.status_changed')->sole();

        $this->assertSame(Anime::STATUS_WATCHING, $entry->properties['from']);
        $this->assertSame(Anime::STATUS_DROPPED, $entry->properties['to']);
    }

    public function test_a_rejected_transition_does_not_create_an_audit_entry(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $session = FocusSession::create([
            'user_id' => $user->id,
            'started_at' => now(),
            'planned_minutes' => 60,
            'status' => FocusSession::STATUS_IN_PROGRESS,
            'paused_at' => now(),
        ]);

        // Já está pausada: markPaused não afeta linha e nada deve ser auditado.
        $this->assertFalse(app(PauseFocusSessionUseCase::class)->execute($session->id));
        $this->assertSame(0, AuditLog::count());
    }

    public function test_each_user_only_gets_entries_for_their_own_actions(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();

        $this->actingAs($alice);
        app(StartFocusSessionUseCase::class)->execute();

        $this->actingAs($bob);
        app(StartFocusSessionUseCase::class)->execute();

        $this->assertSame(1, AuditLog::where('user_id', $alice->id)->count());
        $this->assertSame(1, AuditLog::where('user_id', $bob->id)->count());
    }

    public function test_domain_activities_are_dispatched_to_the_audit_queue(): void
    {
        Queue::fake();

        $user = User::factory()->create();
        $this->actingAs($user);

        $session = app(StartFocusSessionUseCase::class)->execute();

        Queue::assertPushedOn('default', CallQueuedListener::class, function (CallQueuedListener $job) use ($session, $user): bool {
            $activity = $job->data[0] ?? null;

            return $job->class === RecordDomainActivity::class
                && $job->method === 'handle'
                && $activity instanceof DomainActivity
                && $activity->name === 'focus_session.started'
                && $activity->subjectType === $session->getMorphClass()
                && $activity->subjectId === $session->id
                && $activity->userId === $user->id;
        });

        $this->assertSame(0, AuditLog::count());
    }

    public function test_the_queued_listener_records_activity_without_an_authenticated_session(): void
    {
        $user = User::factory()->create();
        $this->assertGuest();

        (new RecordDomainActivity)->handle(new DomainActivity(
            name: 'focus_session.started',
            subjectType: FocusSession::class,
            subjectId: 123,
            properties: ['mode' => 'hard'],
            userId: $user->id,
        ));

        $entry = AuditLog::sole();

        $this->assertSame($user->id, $entry->user_id);
        $this->assertSame('focus_session.started', $entry->event);
        $this->assertSame(FocusSession::class, $entry->subject_type);
        $this->assertSame(123, $entry->subject_id);
        $this->assertSame(['mode' => 'hard'], $entry->properties);
    }

    public function test_activity_is_not_recorded_without_an_actor(): void
    {
        // Comandos de sistema e testes unitários não têm ator autenticado.
        event(new DomainActivity(name: 'focus_session.started'));

        $this->assertSame(0, AuditLog::count());
    }
}

<?php

namespace Tests\Feature;

use App\Exceptions\DomainRuleViolation;
use App\Models\FocusSession;
use App\Models\User;
use App\UseCases\FocusSession\StartFocusSessionUseCase;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FocusSessionGuardTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_second_start_for_the_same_user_is_rejected(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $useCase = app(StartFocusSessionUseCase::class);

        $first = $useCase->execute();

        try {
            $useCase->execute();
            $this->fail('A segunda sessão deveria ter sido rejeitada.');
        } catch (DomainRuleViolation $exception) {
            $this->assertSame('Você já possui uma sessão de foco ativa.', $exception->getMessage());
        }

        $this->assertSame(1, FocusSession::where('user_id', $user->id)->count());
        $this->assertSame(1, FocusSession::where('user_id', $user->id)->where('id', $first->id)->count());
    }

    public function test_a_paused_session_still_blocks_a_new_start(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        FocusSession::create([
            'user_id' => $user->id,
            'started_at' => now(),
            'planned_minutes' => 60,
            'status' => FocusSession::STATUS_IN_PROGRESS,
            'paused_at' => now(),
        ]);

        $this->expectException(DomainRuleViolation::class);

        app(StartFocusSessionUseCase::class)->execute();
    }

    public function test_the_database_rejects_a_second_active_session_for_the_same_user(): void
    {
        $user = User::factory()->create();

        FocusSession::create([
            'user_id' => $user->id,
            'started_at' => now(),
            'planned_minutes' => 60,
            'status' => FocusSession::STATUS_IN_PROGRESS,
        ]);

        $this->expectException(UniqueConstraintViolationException::class);

        FocusSession::create([
            'user_id' => $user->id,
            'started_at' => now(),
            'planned_minutes' => 60,
            'status' => FocusSession::STATUS_IN_PROGRESS,
        ]);
    }

    public function test_finished_sessions_do_not_block_a_new_start(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        FocusSession::create([
            'user_id' => $user->id,
            'started_at' => now()->subHours(2),
            'ended_at' => now()->subHour(),
            'planned_minutes' => 60,
            'status' => FocusSession::STATUS_COMPLETED,
        ]);

        FocusSession::create([
            'user_id' => $user->id,
            'started_at' => now()->subHour(),
            'ended_at' => now()->subMinutes(30),
            'planned_minutes' => 60,
            'status' => FocusSession::STATUS_CANCELLED,
        ]);

        $session = app(StartFocusSessionUseCase::class)->execute();

        $this->assertSame(FocusSession::STATUS_IN_PROGRESS, $session->status);
        $this->assertSame(1, FocusSession::where('user_id', $user->id)
            ->where('status', FocusSession::STATUS_IN_PROGRESS)
            ->count());
    }

    public function test_another_user_can_have_their_own_active_session(): void
    {
        $firstUser = User::factory()->create();
        $secondUser = User::factory()->create();

        $this->actingAs($firstUser);
        app(StartFocusSessionUseCase::class)->execute();

        $this->actingAs($secondUser);
        $session = app(StartFocusSessionUseCase::class)->execute();

        $this->assertSame($secondUser->id, $session->user_id);
        $this->assertSame(2, FocusSession::where('status', FocusSession::STATUS_IN_PROGRESS)->count());
    }
}

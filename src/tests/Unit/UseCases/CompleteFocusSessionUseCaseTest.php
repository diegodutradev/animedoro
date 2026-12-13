<?php

namespace Tests\Unit\UseCases;

use App\Models\FocusSession;
use App\Repositories\Contracts\FocusSessionRepositoryInterface;
use App\UseCases\FocusSession\CompleteFocusSessionUseCase;
use Carbon\Carbon;
use Mockery;
use Tests\TestCase;

class CompleteFocusSessionUseCaseTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_it_completes_the_session_when_the_time_has_really_passed(): void
    {
        Carbon::setTestNow('2026-08-06 12:00:00');

        $session = new FocusSession([
            'started_at' => Carbon::parse('2026-08-06 10:00:00'),
            'planned_minutes' => 60,
            'status' => FocusSession::STATUS_IN_PROGRESS,
        ]);
        $session->id = 42;

        $focusSessions = Mockery::mock(FocusSessionRepositoryInterface::class);
        $focusSessions->shouldReceive('find')->once()->with(42)->andReturn($session);
        $focusSessions->shouldReceive('markCompleted')->once()->with(42, Mockery::on(
            fn (Carbon $endedAt) => $endedAt->equalTo(Carbon::parse('2026-08-06 11:00:00'))
        ))->andReturn(true);

        $result = (new CompleteFocusSessionUseCase($focusSessions))->execute(42);

        $this->assertTrue($result);
    }

    public function test_it_does_not_complete_the_session_before_the_planned_time(): void
    {
        $session = new FocusSession([
            'started_at' => now()->subMinutes(5),
            'planned_minutes' => 60,
            'status' => FocusSession::STATUS_IN_PROGRESS,
        ]);
        $session->id = 42;

        $focusSessions = Mockery::mock(FocusSessionRepositoryInterface::class);
        $focusSessions->shouldReceive('find')->once()->with(42)->andReturn($session);
        $focusSessions->shouldNotReceive('markCompleted');

        $result = (new CompleteFocusSessionUseCase($focusSessions))->execute(42);

        $this->assertFalse($result);
    }

    public function test_it_does_not_complete_a_paused_session(): void
    {
        $session = new FocusSession([
            'started_at' => now()->subHours(2),
            'planned_minutes' => 60,
            'status' => FocusSession::STATUS_IN_PROGRESS,
            'paused_at' => now()->subMinutes(10),
        ]);
        $session->id = 42;

        $focusSessions = Mockery::mock(FocusSessionRepositoryInterface::class);
        $focusSessions->shouldReceive('find')->once()->with(42)->andReturn($session);
        $focusSessions->shouldNotReceive('markCompleted');

        $result = (new CompleteFocusSessionUseCase($focusSessions))->execute(42);

        $this->assertFalse($result);
    }

    public function test_it_does_not_complete_an_already_completed_session(): void
    {
        $session = new FocusSession([
            'started_at' => now()->subHours(2),
            'ended_at' => now()->subHour(),
            'planned_minutes' => 60,
            'status' => FocusSession::STATUS_COMPLETED,
        ]);
        $session->id = 42;

        $focusSessions = Mockery::mock(FocusSessionRepositoryInterface::class);
        $focusSessions->shouldReceive('find')->once()->with(42)->andReturn($session);
        $focusSessions->shouldNotReceive('markCompleted');

        $result = (new CompleteFocusSessionUseCase($focusSessions))->execute(42);

        $this->assertFalse($result);
    }

    public function test_it_returns_false_when_the_conditional_update_loses_the_race(): void
    {
        $session = new FocusSession([
            'started_at' => now()->subHours(2),
            'planned_minutes' => 60,
            'status' => FocusSession::STATUS_IN_PROGRESS,
        ]);
        $session->id = 42;

        $focusSessions = Mockery::mock(FocusSessionRepositoryInterface::class);
        $focusSessions->shouldReceive('find')->once()->with(42)->andReturn($session);
        $focusSessions->shouldReceive('markCompleted')->once()->andReturn(false);

        $result = (new CompleteFocusSessionUseCase($focusSessions))->execute(42);

        $this->assertFalse($result);
    }
}

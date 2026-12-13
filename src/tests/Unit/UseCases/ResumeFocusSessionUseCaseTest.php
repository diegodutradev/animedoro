<?php

namespace Tests\Unit\UseCases;

use App\Models\FocusSession;
use App\Repositories\Contracts\FocusSessionRepositoryInterface;
use App\UseCases\FocusSession\ResumeFocusSessionUseCase;
use Carbon\Carbon;
use Mockery;
use Tests\TestCase;

class ResumeFocusSessionUseCaseTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_it_adds_the_paused_duration_to_the_accumulated_total(): void
    {
        $session = new FocusSession([
            'status' => FocusSession::STATUS_IN_PROGRESS,
            'paused_at' => Carbon::parse('2026-08-06 10:00:00'),
            'total_paused_seconds' => 30,
        ]);
        $session->id = 42;

        Carbon::setTestNow('2026-08-06 10:05:00'); // 5 minutos de pausa

        $focusSessions = Mockery::mock(FocusSessionRepositoryInterface::class);
        $focusSessions->shouldReceive('find')->once()->with(42)->andReturn($session);
        $focusSessions->shouldReceive('markResumed')->once()->with(42, 330)->andReturn(true);

        $result = (new ResumeFocusSessionUseCase($focusSessions))->execute(42);

        $this->assertSame(330, $result);
    }

    public function test_it_does_nothing_when_the_session_is_not_paused(): void
    {
        $session = new FocusSession([
            'status' => FocusSession::STATUS_IN_PROGRESS,
            'total_paused_seconds' => 30,
        ]);
        $session->id = 42;

        $focusSessions = Mockery::mock(FocusSessionRepositoryInterface::class);
        $focusSessions->shouldReceive('find')->once()->with(42)->andReturn($session);
        $focusSessions->shouldNotReceive('markResumed');

        $result = (new ResumeFocusSessionUseCase($focusSessions))->execute(42);

        $this->assertSame(30, $result);
    }

    public function test_it_returns_zero_when_the_session_does_not_exist(): void
    {
        $focusSessions = Mockery::mock(FocusSessionRepositoryInterface::class);
        $focusSessions->shouldReceive('find')->once()->with(42)->andReturnNull();
        $focusSessions->shouldNotReceive('markResumed');

        $result = (new ResumeFocusSessionUseCase($focusSessions))->execute(42);

        $this->assertSame(0, $result);
    }

    public function test_it_does_not_resume_a_cancelled_session(): void
    {
        $session = new FocusSession([
            'status' => FocusSession::STATUS_CANCELLED,
            'paused_at' => now()->subMinute(),
            'total_paused_seconds' => 120,
        ]);
        $session->id = 42;

        $focusSessions = Mockery::mock(FocusSessionRepositoryInterface::class);
        $focusSessions->shouldReceive('find')->once()->with(42)->andReturn($session);
        $focusSessions->shouldNotReceive('markResumed');

        $result = (new ResumeFocusSessionUseCase($focusSessions))->execute(42);

        $this->assertSame(120, $result);
    }

    public function test_it_does_not_resume_a_completed_session(): void
    {
        $session = new FocusSession([
            'status' => FocusSession::STATUS_COMPLETED,
            'paused_at' => now()->subMinute(),
            'total_paused_seconds' => 30,
        ]);
        $session->id = 42;

        $focusSessions = Mockery::mock(FocusSessionRepositoryInterface::class);
        $focusSessions->shouldReceive('find')->once()->with(42)->andReturn($session);
        $focusSessions->shouldNotReceive('markResumed');

        $result = (new ResumeFocusSessionUseCase($focusSessions))->execute(42);

        $this->assertSame(30, $result);
    }

    public function test_it_returns_the_persisted_total_when_another_request_already_resumed(): void
    {
        $session = new FocusSession([
            'status' => FocusSession::STATUS_IN_PROGRESS,
            'paused_at' => Carbon::parse('2026-08-06 10:00:00'),
            'total_paused_seconds' => 30,
        ]);
        $session->id = 42;

        $fresh = new FocusSession([
            'status' => FocusSession::STATUS_IN_PROGRESS,
            'total_paused_seconds' => 330,
        ]);
        $fresh->id = 42;

        Carbon::setTestNow('2026-08-06 10:05:00');

        $focusSessions = Mockery::mock(FocusSessionRepositoryInterface::class);
        $focusSessions->shouldReceive('find')->once()->with(42)->andReturn($session);
        $focusSessions->shouldReceive('markResumed')->once()->with(42, 330)->andReturn(false);
        $focusSessions->shouldReceive('find')->once()->with(42)->andReturn($fresh);

        $result = (new ResumeFocusSessionUseCase($focusSessions))->execute(42);

        $this->assertSame(330, $result);
    }
}

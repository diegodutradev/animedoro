<?php

namespace Tests\Unit\UseCases;

use App\Models\FocusSession;
use App\Repositories\Contracts\FocusSessionRepositoryInterface;
use App\UseCases\FocusSession\PauseFocusSessionUseCase;
use Carbon\Carbon;
use Mockery;
use Tests\TestCase;

class PauseFocusSessionUseCaseTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_it_records_the_moment_the_session_was_paused(): void
    {
        Carbon::setTestNow('2026-08-06 10:00:00');

        $session = new FocusSession([
            'status' => FocusSession::STATUS_IN_PROGRESS,
            'paused_at' => null,
        ]);
        $session->id = 42;

        $focusSessions = Mockery::mock(FocusSessionRepositoryInterface::class);
        $focusSessions->shouldReceive('find')->once()->with(42)->andReturn($session);
        $focusSessions->shouldReceive('markPaused')->once()->with(42, Mockery::on(
            fn (Carbon $pausedAt) => $pausedAt->equalTo(Carbon::parse('2026-08-06 10:00:00'))
        ))->andReturn(true);

        $result = (new PauseFocusSessionUseCase($focusSessions))->execute(42);

        $this->assertTrue($result);
    }

    public function test_it_does_not_pause_the_session_twice(): void
    {
        $session = new FocusSession([
            'status' => FocusSession::STATUS_IN_PROGRESS,
            'paused_at' => now()->subMinute(),
        ]);
        $session->id = 42;

        $focusSessions = Mockery::mock(FocusSessionRepositoryInterface::class);
        $focusSessions->shouldReceive('find')->once()->with(42)->andReturn($session);
        $focusSessions->shouldNotReceive('markPaused');

        $result = (new PauseFocusSessionUseCase($focusSessions))->execute(42);

        $this->assertFalse($result);
    }

    public function test_it_does_not_pause_a_completed_session(): void
    {
        $session = new FocusSession([
            'status' => FocusSession::STATUS_COMPLETED,
            'paused_at' => null,
        ]);
        $session->id = 42;

        $focusSessions = Mockery::mock(FocusSessionRepositoryInterface::class);
        $focusSessions->shouldReceive('find')->once()->with(42)->andReturn($session);
        $focusSessions->shouldNotReceive('markPaused');

        $result = (new PauseFocusSessionUseCase($focusSessions))->execute(42);

        $this->assertFalse($result);
    }

    public function test_it_does_nothing_when_the_session_does_not_exist(): void
    {
        $focusSessions = Mockery::mock(FocusSessionRepositoryInterface::class);
        $focusSessions->shouldReceive('find')->once()->with(42)->andReturnNull();
        $focusSessions->shouldNotReceive('markPaused');

        $result = (new PauseFocusSessionUseCase($focusSessions))->execute(42);

        $this->assertFalse($result);
    }
}

<?php

namespace Tests\Unit\UseCases;

use App\Models\FocusSession;
use App\Repositories\Contracts\FocusSessionRepositoryInterface;
use App\UseCases\FocusSession\CancelFocusSessionUseCase;
use Carbon\Carbon;
use Mockery;
use Tests\TestCase;

class CancelFocusSessionUseCaseTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_it_cancels_a_session_that_is_not_paused(): void
    {
        $session = new FocusSession([
            'status' => FocusSession::STATUS_IN_PROGRESS,
            'total_paused_seconds' => 60,
        ]);
        $session->id = 42;

        $focusSessions = Mockery::mock(FocusSessionRepositoryInterface::class);
        $focusSessions->shouldReceive('find')->once()->with(42)->andReturn($session);
        $focusSessions->shouldReceive('markCancelled')->once()->with(42, Mockery::type(Carbon::class), 60)->andReturn(true);

        $result = (new CancelFocusSessionUseCase($focusSessions))->execute(42);

        $this->assertTrue($result);
    }

    public function test_it_closes_an_open_pause_before_cancelling(): void
    {
        $session = new FocusSession([
            'status' => FocusSession::STATUS_IN_PROGRESS,
            'paused_at' => Carbon::parse('2026-08-06 10:00:00'),
            'total_paused_seconds' => 60,
        ]);
        $session->id = 42;

        Carbon::setTestNow('2026-08-06 10:10:00'); // pausado há 10 minutos, cancela sem retomar

        $focusSessions = Mockery::mock(FocusSessionRepositoryInterface::class);
        $focusSessions->shouldReceive('find')->once()->with(42)->andReturn($session);
        $focusSessions->shouldReceive('markCancelled')->once()->with(42, Mockery::type(Carbon::class), 660)->andReturn(true);

        $result = (new CancelFocusSessionUseCase($focusSessions))->execute(42);

        $this->assertTrue($result);
    }

    public function test_it_does_not_revert_a_completed_session(): void
    {
        $session = new FocusSession([
            'status' => FocusSession::STATUS_COMPLETED,
            'ended_at' => now()->subMinutes(5),
        ]);
        $session->id = 42;

        $focusSessions = Mockery::mock(FocusSessionRepositoryInterface::class);
        $focusSessions->shouldReceive('find')->once()->with(42)->andReturn($session);
        $focusSessions->shouldNotReceive('markCancelled');

        $result = (new CancelFocusSessionUseCase($focusSessions))->execute(42);

        $this->assertFalse($result);
    }

    public function test_it_treats_a_second_cancel_as_a_no_op(): void
    {
        $session = new FocusSession([
            'status' => FocusSession::STATUS_CANCELLED,
            'ended_at' => now()->subMinutes(5),
        ]);
        $session->id = 42;

        $focusSessions = Mockery::mock(FocusSessionRepositoryInterface::class);
        $focusSessions->shouldReceive('find')->once()->with(42)->andReturn($session);
        $focusSessions->shouldNotReceive('markCancelled');

        $result = (new CancelFocusSessionUseCase($focusSessions))->execute(42);

        $this->assertFalse($result);
    }

    public function test_it_does_nothing_when_the_session_does_not_exist(): void
    {
        $focusSessions = Mockery::mock(FocusSessionRepositoryInterface::class);
        $focusSessions->shouldReceive('find')->once()->with(42)->andReturnNull();
        $focusSessions->shouldNotReceive('markCancelled');

        $result = (new CancelFocusSessionUseCase($focusSessions))->execute(42);

        $this->assertFalse($result);
    }
}

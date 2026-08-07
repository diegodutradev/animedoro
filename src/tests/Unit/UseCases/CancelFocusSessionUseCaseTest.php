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
        $session = new FocusSession(['total_paused_seconds' => 60]);
        $session->id = 42;

        $focusSessions = Mockery::mock(FocusSessionRepositoryInterface::class);
        $focusSessions->shouldReceive('find')->once()->with(42)->andReturn($session);
        $focusSessions->shouldReceive('update')->once()->with(42, Mockery::on(
            fn (array $data) => $data['status'] === FocusSession::STATUS_CANCELLED
                && $data['paused_at'] === null
                && $data['total_paused_seconds'] === 60
        ));

        (new CancelFocusSessionUseCase($focusSessions))->execute(42);
    }

    public function test_it_closes_an_open_pause_before_cancelling(): void
    {
        $session = new FocusSession([
            'paused_at' => Carbon::parse('2026-08-06 10:00:00'),
            'total_paused_seconds' => 60,
        ]);
        $session->id = 42;

        Carbon::setTestNow('2026-08-06 10:10:00'); // pausado há 10 minutos, cancela sem retomar

        $focusSessions = Mockery::mock(FocusSessionRepositoryInterface::class);
        $focusSessions->shouldReceive('find')->once()->with(42)->andReturn($session);
        $focusSessions->shouldReceive('update')->once()->with(42, Mockery::on(
            fn (array $data) => $data['status'] === FocusSession::STATUS_CANCELLED
                && $data['paused_at'] === null
                && $data['total_paused_seconds'] === 660 // 60 + 600 segundos da pausa em aberto
        ));

        (new CancelFocusSessionUseCase($focusSessions))->execute(42);
    }
}
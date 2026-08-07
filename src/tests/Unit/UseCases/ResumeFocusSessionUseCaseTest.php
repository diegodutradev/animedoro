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
            'paused_at' => Carbon::parse('2026-08-06 10:00:00'),
            'total_paused_seconds' => 30,
        ]);
        $session->id = 42;

        Carbon::setTestNow('2026-08-06 10:05:00'); // 5 minutos de pausa

        $focusSessions = Mockery::mock(FocusSessionRepositoryInterface::class);
        $focusSessions->shouldReceive('find')->once()->with(42)->andReturn($session);
        $focusSessions->shouldReceive('update')->once()->with(42, [
            'paused_at' => null,
            'total_paused_seconds' => 330, // 30 + 300 segundos
        ]);

        $result = (new ResumeFocusSessionUseCase($focusSessions))->execute(42);

        $this->assertSame(330, $result);
    }

    public function test_it_does_nothing_when_the_session_is_not_paused(): void
    {
        $session = new FocusSession(['total_paused_seconds' => 30]);
        $session->id = 42;

        $focusSessions = Mockery::mock(FocusSessionRepositoryInterface::class);
        $focusSessions->shouldReceive('find')->once()->with(42)->andReturn($session);
        $focusSessions->shouldNotReceive('update');

        $result = (new ResumeFocusSessionUseCase($focusSessions))->execute(42);

        $this->assertSame(30, $result);
    }
}
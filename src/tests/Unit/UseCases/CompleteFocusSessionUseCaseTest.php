<?php

namespace Tests\Unit\UseCases;

use App\Models\FocusSession;
use App\Repositories\Contracts\FocusSessionRepositoryInterface;
use App\UseCases\FocusSession\CompleteFocusSessionUseCase;
use Mockery;
use Tests\TestCase;

class CompleteFocusSessionUseCaseTest extends TestCase
{
    public function test_it_completes_the_session_when_the_time_has_really_passed(): void
    {
        $session = new FocusSession([
            'started_at' => now()->subHours(2),
            'planned_minutes' => 60,
            'status' => FocusSession::STATUS_IN_PROGRESS,
        ]);
        $session->id = 42;

        $focusSessions = Mockery::mock(FocusSessionRepositoryInterface::class);
        $focusSessions->shouldReceive('find')->once()->with(42)->andReturn($session);
        $focusSessions->shouldReceive('update')->once()->with(42, Mockery::on(
            fn (array $data) => $data['status'] === FocusSession::STATUS_COMPLETED && isset($data['ended_at'])
        ));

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
        $focusSessions->shouldNotReceive('update');

        $result = (new CompleteFocusSessionUseCase($focusSessions))->execute(42);

        $this->assertFalse($result);
    }
}
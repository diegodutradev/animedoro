<?php

namespace Tests\Unit\UseCases;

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

        $focusSessions = Mockery::mock(FocusSessionRepositoryInterface::class);
        $focusSessions->shouldReceive('update')->once()->with(42, Mockery::on(
            fn (array $data) => $data['paused_at']->equalTo(Carbon::parse('2026-08-06 10:00:00'))
        ));

        (new PauseFocusSessionUseCase($focusSessions))->execute(42);
    }
}
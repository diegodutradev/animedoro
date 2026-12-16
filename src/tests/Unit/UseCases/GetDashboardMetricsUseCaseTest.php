<?php

namespace Tests\Unit\UseCases;

use App\Repositories\Contracts\AnimeRepositoryInterface;
use App\Repositories\Contracts\FocusSessionRepositoryInterface;
use App\UseCases\Dashboard\GetDashboardMetricsUseCase;
use Illuminate\Pagination\LengthAwarePaginator;
use Mockery;
use Tests\TestCase;

class GetDashboardMetricsUseCaseTest extends TestCase
{
    public function test_it_computes_the_completion_rate(): void
    {
        $focusSessions = Mockery::mock(FocusSessionRepositoryInterface::class);
        $focusSessions->shouldReceive('totalFocusMinutes')->once()->andReturn(120);
        $focusSessions->shouldReceive('totalEpisodesWatched')->once()->andReturn(5);
        $focusSessions->shouldReceive('completedSessionsCount')->once()->andReturn(3);
        $focusSessions->shouldReceive('cancelledSessionsCount')->once()->andReturn(1);
        $focusSessions->shouldReceive('paginate')->once()->andReturn(new LengthAwarePaginator([], 0, 10));

        $animes = Mockery::mock(AnimeRepositoryInterface::class);
        $animes->shouldReceive('completedCount')->once()->andReturn(2);

        $result = (new GetDashboardMetricsUseCase($focusSessions, $animes))->execute();

        $this->assertSame(75, $result['completionRate']); // 3 de 4 sessões
        $this->assertSame(4, $result['totalSessions']);
        $this->assertSame(3, $result['completedSessions']);
        $this->assertSame(1, $result['cancelledSessions']);
    }

    public function test_completion_rate_is_zero_with_no_sessions(): void
    {
        $focusSessions = Mockery::mock(FocusSessionRepositoryInterface::class);
        $focusSessions->shouldReceive('totalFocusMinutes')->once()->andReturn(0);
        $focusSessions->shouldReceive('totalEpisodesWatched')->once()->andReturn(0);
        $focusSessions->shouldReceive('completedSessionsCount')->once()->andReturn(0);
        $focusSessions->shouldReceive('cancelledSessionsCount')->once()->andReturn(0);
        $focusSessions->shouldReceive('paginate')->once()->andReturn(new LengthAwarePaginator([], 0, 10));

        $animes = Mockery::mock(AnimeRepositoryInterface::class);
        $animes->shouldReceive('completedCount')->once()->andReturn(0);

        $result = (new GetDashboardMetricsUseCase($focusSessions, $animes))->execute();

        $this->assertSame(0, $result['completionRate']);
        $this->assertSame(0, $result['completedSessions']);
        $this->assertSame(0, $result['cancelledSessions']);
    }
}

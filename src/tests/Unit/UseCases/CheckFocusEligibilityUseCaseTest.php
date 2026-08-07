<?php

namespace Tests\Unit\UseCases;

use App\Repositories\Contracts\AnimeRepositoryInterface;
use App\UseCases\FocusSession\CheckFocusEligibilityUseCase;
use Illuminate\Support\Collection;
use Mockery;
use Tests\TestCase;

class CheckFocusEligibilityUseCaseTest extends TestCase
{
    public function test_it_is_eligible_when_there_is_an_available_anime(): void
    {
        $animes = Mockery::mock(AnimeRepositoryInterface::class);
        $animes->shouldReceive('availableToWatch')->once()->andReturn(new Collection([1]));

        $result = (new CheckFocusEligibilityUseCase($animes))->execute();

        $this->assertTrue($result['eligible']);
    }

    public function test_it_reports_no_anime_when_the_library_is_empty(): void
    {
        $animes = Mockery::mock(AnimeRepositoryInterface::class);
        $animes->shouldReceive('availableToWatch')->once()->andReturn(new Collection());
        $animes->shouldReceive('hasAny')->once()->andReturn(false);

        $result = (new CheckFocusEligibilityUseCase($animes))->execute();

        $this->assertSame('no_anime', $result['reason']);
    }

    public function test_it_reports_all_completed_when_nothing_is_available_but_the_library_is_not_empty(): void
    {
        $animes = Mockery::mock(AnimeRepositoryInterface::class);
        $animes->shouldReceive('availableToWatch')->once()->andReturn(new Collection());
        $animes->shouldReceive('hasAny')->once()->andReturn(true);

        $result = (new CheckFocusEligibilityUseCase($animes))->execute();

        $this->assertSame('all_completed', $result['reason']);
    }
}
<?php

namespace Tests\Unit\UseCases;

use App\Domain\FocusMode;
use App\Exceptions\DomainRuleViolation;
use App\Models\FocusSession;
use App\Repositories\Contracts\FocusSessionRepositoryInterface;
use App\UseCases\FocusSession\StartFocusSessionUseCase;
use Mockery;
use Tests\TestCase;

class StartFocusSessionUseCaseTest extends TestCase
{
    public function test_hard_mode_creates_a_sixty_minute_session_worth_two_points(): void
    {
        $repository = Mockery::mock(FocusSessionRepositoryInterface::class);

        $repository->shouldReceive('createIfNoActive')
            ->once()
            ->with(Mockery::on(function (array $data) {
                return $data['planned_minutes'] === 60
                    && $data['mode'] === FocusMode::Hard->value
                    && $data['status'] === FocusSession::STATUS_IN_PROGRESS
                    && isset($data['started_at']);
            }))
            ->andReturn(new FocusSession([
                'planned_minutes' => 60,
                'mode' => FocusMode::Hard->value,
                'status' => FocusSession::STATUS_IN_PROGRESS,
            ]));

        $useCase = new StartFocusSessionUseCase($repository);

        $session = $useCase->execute(FocusMode::Hard);

        $this->assertSame(60, $session->planned_minutes);
        $this->assertSame(FocusMode::Hard, $session->mode);
    }

    public function test_easy_mode_creates_a_forty_minute_session_worth_one_point(): void
    {
        $repository = Mockery::mock(FocusSessionRepositoryInterface::class);

        $repository->shouldReceive('createIfNoActive')
            ->once()
            ->with(Mockery::on(function (array $data) {
                return $data['planned_minutes'] === 40
                    && $data['mode'] === FocusMode::Easy->value;
            }))
            ->andReturn(new FocusSession([
                'planned_minutes' => 40,
                'mode' => FocusMode::Easy->value,
                'status' => FocusSession::STATUS_IN_PROGRESS,
            ]));

        $useCase = new StartFocusSessionUseCase($repository);

        $session = $useCase->execute(FocusMode::Easy);

        $this->assertSame(40, $session->planned_minutes);
        $this->assertSame(FocusMode::Easy, $session->mode);
        $this->assertSame(1, $session->mode->sessionPoints());
    }

    public function test_it_defaults_to_hard_mode_to_preserve_the_previous_behavior(): void
    {
        $repository = Mockery::mock(FocusSessionRepositoryInterface::class);

        $repository->shouldReceive('createIfNoActive')
            ->once()
            ->with(Mockery::on(fn (array $data) => $data['mode'] === FocusMode::Hard->value))
            ->andReturn(new FocusSession([
                'planned_minutes' => 60,
                'mode' => FocusMode::Hard->value,
                'status' => FocusSession::STATUS_IN_PROGRESS,
            ]));

        $session = (new StartFocusSessionUseCase($repository))->execute();

        $this->assertSame(FocusMode::Hard, $session->mode);
    }

    public function test_it_does_not_create_a_session_when_the_repository_finds_an_active_one(): void
    {
        $repository = Mockery::mock(FocusSessionRepositoryInterface::class);

        $repository->shouldReceive('createIfNoActive')
            ->once()
            ->andReturnNull();

        $useCase = new StartFocusSessionUseCase($repository);

        $this->expectException(DomainRuleViolation::class);
        $this->expectExceptionMessage(
            'Você já possui uma sessão de foco ativa.'
        );

        $useCase->execute();
    }
}

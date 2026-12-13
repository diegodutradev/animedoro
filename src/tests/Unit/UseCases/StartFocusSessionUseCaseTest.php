<?php

namespace Tests\Unit\UseCases;

use App\Exceptions\DomainRuleViolation;
use App\Models\FocusSession;
use App\Repositories\Contracts\FocusSessionRepositoryInterface;
use App\UseCases\FocusSession\StartFocusSessionUseCase;
use Mockery;
use Tests\TestCase;

class StartFocusSessionUseCaseTest extends TestCase
{
    public function test_it_creates_a_session_with_the_configured_planned_minutes(): void
    {
        config(['focus.duration_minutes' => 60]);

        $repository = Mockery::mock(FocusSessionRepositoryInterface::class);

        $repository->shouldReceive('findActive')
            ->once()
            ->andReturnNull();

        $repository->shouldReceive('create')
            ->once()
            ->with(Mockery::on(function (array $data) {
                return $data['planned_minutes'] === 60
                    && $data['status'] === FocusSession::STATUS_IN_PROGRESS
                    && isset($data['started_at']);
            }))
            ->andReturn(new FocusSession([
                'planned_minutes' => 60,
                'status' => FocusSession::STATUS_IN_PROGRESS,
            ]));

        $useCase = new StartFocusSessionUseCase($repository);

        $session = $useCase->execute();

        $this->assertSame(60, $session->planned_minutes);
    }

    public function test_it_does_not_create_a_session_when_another_is_active(): void
    {
        $repository = Mockery::mock(FocusSessionRepositoryInterface::class);

        $activeSession = new FocusSession;
        $activeSession->status = FocusSession::STATUS_IN_PROGRESS;

        $repository->shouldReceive('findActive')
            ->once()
            ->andReturn($activeSession);

        $repository->shouldNotReceive('create');

        $useCase = new StartFocusSessionUseCase($repository);

        $this->expectException(DomainRuleViolation::class);
        $this->expectExceptionMessage(
            'Você já possui uma sessão de foco ativa.'
        );

        $useCase->execute();
    }

    public function test_it_does_not_create_a_session_when_another_is_paused(): void
    {
        $repository = Mockery::mock(FocusSessionRepositoryInterface::class);

        $pausedSession = new FocusSession;
        $pausedSession->status = FocusSession::STATUS_IN_PROGRESS;
        $pausedSession->paused_at = now();

        $repository->shouldReceive('findActive')
            ->once()
            ->andReturn($pausedSession);

        $repository->shouldNotReceive('create');

        $useCase = new StartFocusSessionUseCase($repository);

        $this->expectException(DomainRuleViolation::class);
        $this->expectExceptionMessage(
            'Você já possui uma sessão de foco ativa.'
        );

        $useCase->execute();
    }
}

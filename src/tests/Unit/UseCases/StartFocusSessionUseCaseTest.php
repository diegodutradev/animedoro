<?php

namespace Tests\Unit\UseCases;

use App\Models\FocusSession;
use App\Repositories\Contracts\FocusSessionRepositoryInterface;
use App\UseCases\FocusSession\StartFocusSessionUseCase;
use Mockery;
use Tests\TestCase;

class StartFocusSessionUseCaseTest extends TestCase
{
    public function test_it_creates_a_session_with_the_given_planned_minutes(): void
    {
        $repository = Mockery::mock(FocusSessionRepositoryInterface::class);

        $repository->shouldReceive('create')
            ->once()
            ->with(Mockery::on(function (array $data) {
                return $data['planned_minutes'] === 60
                    && $data['status'] === FocusSession::STATUS_IN_PROGRESS
                    && isset($data['started_at']);
            }))
            ->andReturn(new FocusSession(['planned_minutes' => 60, 'status' => FocusSession::STATUS_IN_PROGRESS]));

        $useCase = new StartFocusSessionUseCase($repository);
        $session = $useCase->execute(60);

        $this->assertSame(60, $session->planned_minutes);
    }
}
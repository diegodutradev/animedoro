<?php

namespace Tests\Unit\Domain;

use App\Domain\Avatar;
use App\Domain\RankingMomentum;
use App\DTO\LeaderboardEntry;
use App\DTO\RankingProgress;
use Illuminate\Support\Collection;
use PHPUnit\Framework\TestCase;

class RankingMomentumTest extends TestCase
{
    public function test_unranked_user_has_no_position_and_still_sees_the_podium(): void
    {
        $progress = RankingMomentum::fromStandings(
            $this->entries([
                [1, 'Ana', 1, 5, 120],
                [2, 'Bruno', 2, 3, 80],
            ]),
            null,
            false,
        );

        $this->assertSame(RankingProgress::STATUS_UNRANKED, $progress->status);
        $this->assertTrue($progress->isUnranked());
        $this->assertFalse($progress->isRanked());
        $this->assertNull($progress->me);
        $this->assertNull($progress->target);
        $this->assertSame(0, $progress->progressPercent);
        $this->assertCount(2, $progress->podium);
    }

    public function test_opted_out_user_is_masked_even_when_a_position_is_passed(): void
    {
        $me = $this->entry(7, 'Marina', 1, 5, 120);

        $progress = RankingMomentum::fromStandings(
            $this->entries([
                [7, 'Marina', 1, 5, 120],
                [8, 'Ana', 2, 3, 80],
            ]),
            $me,
            true,
        );

        $this->assertSame(RankingProgress::STATUS_OPTED_OUT, $progress->status);
        $this->assertTrue($progress->isOptedOut());
        $this->assertNull($progress->me);
        $this->assertNull($progress->target);
        $this->assertNull($progress->pointsGap);
        $this->assertNull($progress->minutesGap);
        $this->assertSame(0, $progress->progressPercent);
        $this->assertCount(2, $progress->podium);
    }

    public function test_ranked_user_sees_the_points_gap_to_the_entry_ahead(): void
    {
        $me = $this->entry(7, 'Marina', 2, 5, 100);

        $progress = RankingMomentum::fromStandings(
            $this->entries([
                [8, 'Ana', 1, 8, 160],
                [7, 'Marina', 2, 5, 100],
                [9, 'Bruno', 3, 3, 60],
            ]),
            $me,
            false,
        );

        $this->assertSame(RankingProgress::STATUS_RANKED, $progress->status);
        $this->assertSame($me, $progress->me);
        $this->assertSame('Ana', $progress->target->name);
        $this->assertSame(3, $progress->pointsGap);
        $this->assertNull($progress->minutesGap);
        $this->assertSame(63, $progress->progressPercent); // 5/8
        $this->assertCount(3, $progress->podium);
    }

    public function test_tied_user_needs_more_focus_minutes_to_overtake(): void
    {
        $me = $this->entry(7, 'Marina', 2, 5, 100);

        $progress = RankingMomentum::fromStandings(
            $this->entries([
                [8, 'Ana', 1, 5, 140],
                [7, 'Marina', 2, 5, 100],
            ]),
            $me,
            false,
        );

        $this->assertSame(RankingProgress::STATUS_RANKED, $progress->status);
        $this->assertSame(0, $progress->pointsGap);
        $this->assertSame(41, $progress->minutesGap); // 140 - 100 + 1
        $this->assertSame(71, $progress->progressPercent); // 100/141
    }

    public function test_leader_sees_full_progress_and_the_advantage_over_the_runner_up(): void
    {
        $me = $this->entry(7, 'Marina', 1, 9, 160);

        $progress = RankingMomentum::fromStandings(
            $this->entries([
                [7, 'Marina', 1, 9, 160],
                [8, 'Ana', 2, 7, 120],
            ]),
            $me,
            false,
        );

        $this->assertSame(RankingProgress::STATUS_LEADER, $progress->status);
        $this->assertTrue($progress->isLeader());
        $this->assertSame('Ana', $progress->target->name);
        $this->assertSame(2, $progress->pointsGap);
        $this->assertNull($progress->minutesGap);
        $this->assertSame(100, $progress->progressPercent);
    }

    public function test_leader_tied_on_points_shows_the_focus_minutes_advantage(): void
    {
        $me = $this->entry(7, 'Marina', 1, 5, 100);

        $progress = RankingMomentum::fromStandings(
            $this->entries([
                [7, 'Marina', 1, 5, 100],
                [8, 'Ana', 2, 5, 80],
            ]),
            $me,
            false,
        );

        $this->assertSame(RankingProgress::STATUS_LEADER, $progress->status);
        $this->assertSame(0, $progress->pointsGap);
        $this->assertSame(20, $progress->minutesGap);
        $this->assertSame(100, $progress->progressPercent);
    }

    public function test_leader_without_a_runner_up_has_no_gap(): void
    {
        $me = $this->entry(7, 'Marina', 1, 5, 100);

        $progress = RankingMomentum::fromStandings(
            $this->entries([[7, 'Marina', 1, 5, 100]]),
            $me,
            false,
        );

        $this->assertSame(RankingProgress::STATUS_LEADER, $progress->status);
        $this->assertNull($progress->target);
        $this->assertNull($progress->pointsGap);
        $this->assertNull($progress->minutesGap);
        $this->assertSame(100, $progress->progressPercent);
    }

    public function test_user_outside_top_fifty_uses_the_last_listed_entry_as_target(): void
    {
        $me = $this->entry(99, 'Fora do Top', 51, 4, 90);

        $progress = RankingMomentum::fromStandings(
            $this->entries([
                [49, 'Quadragésimo nono', 49, 8, 160],
                [48, 'Quinquagésimo', 50, 7, 120],
            ]),
            $me,
            false,
        );

        $this->assertSame(RankingProgress::STATUS_OUTSIDE_TOP, $progress->status);
        $this->assertTrue($progress->isOutsideTop());
        $this->assertSame(51, $progress->me->position);
        $this->assertSame('Quinquagésimo', $progress->target->name);
        $this->assertSame(3, $progress->pointsGap);
        $this->assertNull($progress->minutesGap);
        $this->assertSame(57, $progress->progressPercent); // 4/7
    }

    public function test_user_outside_top_tied_on_points_needs_more_focus_minutes(): void
    {
        $me = $this->entry(99, 'Fora do Top', 51, 5, 90);

        $progress = RankingMomentum::fromStandings(
            $this->entries([
                [48, 'Quinquagésimo', 50, 5, 100],
            ]),
            $me,
            false,
        );

        $this->assertSame(RankingProgress::STATUS_OUTSIDE_TOP, $progress->status);
        $this->assertSame(0, $progress->pointsGap);
        $this->assertSame(11, $progress->minutesGap); // 100 - 90 + 1
        $this->assertSame(89, $progress->progressPercent); // 90/101
    }

    /**
     * @return Collection<int, LeaderboardEntry>
     */
    private function entries(array $rows): Collection
    {
        return collect($rows)->map(fn (array $row) => $this->entry(...$row));
    }

    private function entry(int $userId, string $name, int $position, int $points, int $focusMinutes): LeaderboardEntry
    {
        return new LeaderboardEntry(
            userId: $userId,
            name: $name,
            position: $position,
            points: $points,
            focusMinutes: $focusMinutes,
            avatar: Avatar::default(),
        );
    }
}

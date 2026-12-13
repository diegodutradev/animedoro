<?php

namespace Tests\Feature;

use App\Models\Anime;
use App\Models\User;
use App\Repositories\Contracts\AnimeRepositoryInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnimeDataIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_cannot_see_another_users_animes(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $this->actingAs($userA);
        Anime::factory()->create(['user_id' => $userA->id, 'title' => 'Anime da Alice']);

        $this->actingAs($userB);
        Anime::factory()->create(['user_id' => $userB->id, 'title' => 'Anime do Bob']);

        $animes = app(AnimeRepositoryInterface::class)->paginate();

        $this->assertCount(1, $animes);
        $this->assertSame('Anime do Bob', $animes->first()->title);
    }

    public function test_removed_animes_do_not_count_as_completed_in_the_dashboard(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        Anime::factory()->create([
            'user_id' => $user->id,
            'status' => Anime::STATUS_COMPLETED,
        ]);

        $removed = Anime::factory()->create([
            'user_id' => $user->id,
            'status' => Anime::STATUS_COMPLETED,
        ]);
        $removed->delete();

        $this->assertSame(1, app(AnimeRepositoryInterface::class)->completedCount());
    }
}

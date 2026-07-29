<?php

namespace Tests\Unit\Models;

use App\Models\Anime;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnimeTest extends TestCase
{
    use RefreshDatabase;

    public function test_marking_episode_increments_current_episode(): void
    {
        $anime = Anime::factory()->create([
            'current_episode' => 3,
            'total_episodes' => 26,
            'status' => Anime::STATUS_WATCHING,
        ]);

        $anime->markEpisodeWatched(4);

        $this->assertSame(4, $anime->fresh()->current_episode);
        $this->assertSame(Anime::STATUS_WATCHING, $anime->fresh()->status);
    }

    public function test_marking_last_episode_completes_the_anime(): void
    {
        $anime = Anime::factory()->create([
            'current_episode' => 25,
            'total_episodes' => 26,
            'status' => Anime::STATUS_WATCHING,
        ]);

        $anime->markEpisodeWatched(26);

        $this->assertSame(Anime::STATUS_COMPLETED, $anime->fresh()->status);
    }

    public function test_marking_episode_never_moves_progress_backwards(): void
    {
        $anime = Anime::factory()->create([
            'current_episode' => 10,
            'total_episodes' => 26,
        ]);

        $anime->markEpisodeWatched(5); // registro fora de ordem, ex: episódio antigo

        $this->assertSame(10, $anime->fresh()->current_episode);
    }
}
<?php

namespace Tests\Feature;

use App\Models\Anime;
use App\Models\User;
use App\Repositories\Eloquent\EloquentAnimeRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnimeRestoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_re_adding_a_removed_anime_restores_its_previous_progress(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $repository = new EloquentAnimeRepository();

        $anime = $repository->create([
            'user_id' => $user->id,
            'mal_id' => 1,
            'title' => 'Naruto',
            'total_episodes' => 220,
            'current_episode' => 50,
            'status' => Anime::STATUS_WATCHING,
        ]);

        $repository->delete($anime->id);
        $this->assertSoftDeleted('animes', ['id' => $anime->id]);

        $restored = $repository->firstOrCreateByMalId(1, [
            'title' => 'Naruto',
            'total_episodes' => 220,
            'status' => Anime::STATUS_PLAN_TO_WATCH, // dado "novo" vindo da API — deve ser ignorado
        ]);

        $this->assertSame($anime->id, $restored->id);
        $this->assertSame(50, $restored->current_episode);
        $this->assertSame(Anime::STATUS_WATCHING, $restored->status);
        $this->assertNull($restored->fresh()->deleted_at);
    }
}
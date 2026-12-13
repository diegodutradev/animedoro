<?php

namespace Tests\Feature;

use App\Models\Anime;
use App\Models\User;
use App\Repositories\Eloquent\EloquentAnimeRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AnimeRestoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_re_adding_a_removed_anime_restores_its_previous_progress(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $repository = new EloquentAnimeRepository;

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

    public function test_a_concurrent_creation_returns_the_winning_row_instead_of_throwing(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $createdByAnotherRequest = false;

        // Simula a corrida: a linha aparece depois do primeiro SELECT do
        // repositório, mas antes do INSERT. O createOrFirst deve encontrá-la.
        DB::listen(function ($query) use (&$createdByAnotherRequest, $user): void {
            if ($createdByAnotherRequest || ! str_contains($query->sql, 'from `animes`')) {
                return;
            }

            $createdByAnotherRequest = true;

            DB::table('animes')->insert([
                'user_id' => $user->id,
                'mal_id' => 1,
                'title' => 'Criado por outra requisição',
                'status' => Anime::STATUS_WATCHING,
                'current_episode' => 7,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        $anime = (new EloquentAnimeRepository)->firstOrCreateByMalId(1, [
            'title' => 'Naruto',
            'status' => Anime::STATUS_PLAN_TO_WATCH,
        ]);

        $this->assertSame('Criado por outra requisição', $anime->title);
        $this->assertSame(7, $anime->current_episode);
        $this->assertSame(1, Anime::where('user_id', $user->id)->where('mal_id', 1)->count());
    }
}

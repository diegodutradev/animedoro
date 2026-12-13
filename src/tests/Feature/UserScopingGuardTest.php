<?php

namespace Tests\Feature;

use App\Exceptions\DomainRuleViolation;
use App\Models\Anime;
use App\Models\User;
use App\Repositories\Contracts\AnimeRepositoryInterface;
use App\Repositories\Contracts\FocusSessionRepositoryInterface;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class UserScopingGuardTest extends TestCase
{
    use RefreshDatabase;

    public function test_repositories_refuse_to_run_without_an_authenticated_user(): void
    {
        $animes = app(AnimeRepositoryInterface::class);
        $focusSessions = app(FocusSessionRepositoryInterface::class);

        try {
            $animes->paginate();
            $this->fail('O repositório de animes aceitou uma consulta sem usuário.');
        } catch (DomainRuleViolation $exception) {
            $this->assertStringContainsString('autenticado', $exception->getMessage());
        }

        try {
            $focusSessions->findActive();
            $this->fail('O repositório de sessões aceitou uma consulta sem usuário.');
        } catch (DomainRuleViolation $exception) {
            $this->assertStringContainsString('autenticado', $exception->getMessage());
        }
    }

    public function test_saving_an_anime_from_another_user_is_rejected(): void
    {
        $owner = User::factory()->create();
        $attacker = User::factory()->create();

        $anime = Anime::factory()->create([
            'user_id' => $owner->id,
            'status' => Anime::STATUS_WATCHING,
        ]);

        $this->actingAs($attacker);

        $this->expectException(DomainRuleViolation::class);

        app(AnimeRepositoryInterface::class)->save($anime);
    }

    public function test_the_database_rejects_an_anime_without_a_user(): void
    {
        $this->expectException(QueryException::class);

        DB::table('animes')->insert([
            'user_id' => null,
            'mal_id' => 9999,
            'title' => 'Anime órfão',
            'status' => Anime::STATUS_WATCHING,
            'current_episode' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_the_database_rejects_a_focus_session_without_a_user(): void
    {
        $this->expectException(QueryException::class);

        DB::table('focus_sessions')->insert([
            'user_id' => null,
            'started_at' => now(),
            'planned_minutes' => 60,
            'status' => 'in_progress',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}

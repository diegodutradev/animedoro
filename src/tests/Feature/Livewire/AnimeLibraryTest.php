<?php

namespace Tests\Feature\Livewire;

use App\Livewire\AnimeLibrary;
use App\Models\Anime;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AnimeLibraryTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_invalid_status_is_rejected_and_not_persisted(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $anime = Anime::factory()->create([
            'user_id' => $user->id,
            'status' => Anime::STATUS_WATCHING,
            'current_episode' => 3,
            'total_episodes' => 12,
        ]);

        Livewire::test(AnimeLibrary::class)
            ->call('updateStatus', $anime->id, 'forged_status')
            ->assertHasErrors(['status']);

        $this->assertSame(Anime::STATUS_WATCHING, $anime->fresh()->status);
        $this->assertSame(3, $anime->fresh()->current_episode);
    }

    public function test_a_user_cannot_change_the_status_of_another_users_anime(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $this->actingAs($user);

        $anime = Anime::factory()->create([
            'user_id' => $otherUser->id,
            'status' => Anime::STATUS_WATCHING,
        ]);

        Livewire::test(AnimeLibrary::class)
            ->call('updateStatus', $anime->id, Anime::STATUS_COMPLETED)
            ->assertHasNoErrors();

        $this->assertSame(Anime::STATUS_WATCHING, $anime->fresh()->status);
    }

    public function test_a_valid_status_is_applied(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $anime = Anime::factory()->create([
            'user_id' => $user->id,
            'status' => Anime::STATUS_WATCHING,
            'current_episode' => 3,
            'total_episodes' => 12,
        ]);

        Livewire::test(AnimeLibrary::class)
            ->call('updateStatus', $anime->id, Anime::STATUS_COMPLETED)
            ->assertHasNoErrors();

        $anime->refresh();

        $this->assertSame(Anime::STATUS_COMPLETED, $anime->status);
        $this->assertSame(12, $anime->current_episode);
        $this->assertSame(3, $anime->previous_episode);
    }

    public function test_switching_to_plan_to_watch_resets_the_progress(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $anime = Anime::factory()->create([
            'user_id' => $user->id,
            'status' => Anime::STATUS_WATCHING,
            'current_episode' => 3,
            'total_episodes' => 12,
        ]);

        Livewire::test(AnimeLibrary::class)
            ->call('updateStatus', $anime->id, Anime::STATUS_PLAN_TO_WATCH)
            ->assertHasNoErrors();

        $anime->refresh();

        $this->assertSame(Anime::STATUS_PLAN_TO_WATCH, $anime->status);
        $this->assertSame(0, $anime->current_episode);
    }

    public function test_library_renders_redesigned_controls_and_saves_three_digit_episodes(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $anime = Anime::factory()->create([
            'user_id' => $user->id,
            'title' => 'Anime Longo',
            'status' => Anime::STATUS_WATCHING,
            'current_episode' => 98,
            'total_episodes' => 120,
        ]);

        Livewire::test(AnimeLibrary::class)
            ->assertSeeHtml('aria-label="Detalhes do anime"')
            ->assertSeeHtml('data-anime-details')
            ->assertSeeHtml('x-text="selectedAnime.status_label"')
            ->assertSeeHtml('x-text="selectedAnime.current_episode"')
            ->assertSeeHtml('x-text="selectedAnime.progress !== null')
            ->assertSeeHtml('Sinopse')
            ->assertSeeHtml('episode-input w-16')
            ->assertSeeHtml('episode-select-mobile-'.$anime->id)
            ->assertSeeHtml('inputmode="numeric"')
            ->assertSeeHtml('aria-pressed="true"')
            ->call('updateEpisode', $anime->id, 105)
            ->assertHasNoErrors()
            ->assertSeeHtml('value="105"');

        $this->assertSame(105, $anime->fresh()->current_episode);
    }

    public function test_library_lists_only_the_users_active_animes_in_status_priority_order(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $this->actingAs($user);

        Anime::factory()->create([
            'user_id' => $user->id,
            'title' => 'Zeta Concluido',
            'status' => Anime::STATUS_COMPLETED,
            'current_episode' => 12,
            'total_episodes' => 12,
        ]);
        Anime::factory()->create([
            'user_id' => $user->id,
            'title' => 'Beta Abandonado',
            'status' => Anime::STATUS_DROPPED,
            'current_episode' => 2,
            'total_episodes' => 12,
        ]);
        Anime::factory()->create([
            'user_id' => $user->id,
            'title' => 'Alfa Na Fila',
            'status' => Anime::STATUS_PLAN_TO_WATCH,
            'current_episode' => 0,
            'total_episodes' => 24,
        ]);
        Anime::factory()->create([
            'user_id' => $user->id,
            'title' => 'Beta Assistindo',
            'status' => Anime::STATUS_WATCHING,
            'current_episode' => 2,
            'total_episodes' => 12,
            'image_url' => null,
        ]);
        Anime::factory()->create([
            'user_id' => $user->id,
            'title' => 'Alfa Assistindo',
            'status' => Anime::STATUS_WATCHING,
            'current_episode' => 1,
            'total_episodes' => 12,
        ]);
        Anime::factory()->create([
            'user_id' => $otherUser->id,
            'title' => 'Anime de Outro Usuario',
        ]);
        $removed = Anime::factory()->create([
            'user_id' => $user->id,
            'title' => 'Anime Removido',
        ]);
        $removed->delete();

        Livewire::test(AnimeLibrary::class)
            ->assertSeeInOrder([
                'Alfa Assistindo',
                'Beta Assistindo',
                'Alfa Na Fila',
                'Zeta Concluido',
                'Beta Abandonado',
            ])
            ->assertDontSee('Anime de Outro Usuario')
            ->assertDontSee('Anime Removido')
            ->assertSee('5 animes')
            ->assertSee('Sem capa')
            ->assertSee('Assistindo')
            ->assertSee('Na fila')
            ->assertSee('Concluído')
            ->assertSee('Abandonado');
    }

    public function test_library_shows_empty_state_and_singular_counter(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        Livewire::test(AnimeLibrary::class)
            ->assertSee('Sua biblioteca está vazia')
            ->assertSee('0 animes')
            ->assertDontSee('Ver todos os animes');

        Anime::factory()->create([
            'user_id' => $user->id,
            'title' => 'Primeiro Anime',
            'status' => Anime::STATUS_WATCHING,
        ]);

        Livewire::test(AnimeLibrary::class)
            ->assertSee('Primeiro Anime')
            ->assertSee('1 anime')
            ->assertDontSee('1 animes')
            ->assertDontSee('Sua biblioteca está vazia');
    }

    public function test_status_filter_shows_only_matching_animes_and_marks_the_active_pill(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $statuses = [
            Anime::STATUS_WATCHING => ['title' => 'Filtro Assistindo', 'filter' => 'Assistindo', 'card' => 'Assistindo'],
            Anime::STATUS_PLAN_TO_WATCH => ['title' => 'Filtro Na Fila', 'filter' => 'Pretendo assistir', 'card' => 'Na fila'],
            Anime::STATUS_COMPLETED => ['title' => 'Filtro Concluido', 'filter' => 'Concluído', 'card' => 'Concluído'],
            Anime::STATUS_DROPPED => ['title' => 'Filtro Abandonado', 'filter' => 'Abandonado', 'card' => 'Abandonado'],
        ];

        foreach ($statuses as $status => $meta) {
            Anime::factory()->create([
                'user_id' => $user->id,
                'title' => $meta['title'],
                'status' => $status,
                'current_episode' => $status === Anime::STATUS_COMPLETED ? 12 : 0,
                'total_episodes' => 12,
            ]);
        }

        $component = Livewire::test(AnimeLibrary::class)
            ->assertSee('4 animes')
            ->assertSet('statusFilter', '');

        foreach ($statuses as $status => $meta) {
            $component->set('statusFilter', $status)
                ->assertSet('statusFilter', $status)
                ->assertSee($meta['title'])
                ->assertSee($meta['filter'])
                ->assertSee($meta['card'])
                ->assertSee('1 anime')
                ->assertDontSee('1 animes');

            foreach ($statuses as $otherStatus => $otherMeta) {
                if ($otherStatus !== $status) {
                    $component->assertDontSee($otherMeta['title']);
                }
            }

            $html = $component->html();
            $this->assertSame(1, substr_count($html, 'aria-pressed="true"'));
            $this->assertSame(4, substr_count($html, 'aria-pressed="false"'));
        }

        $component->set('statusFilter', '')
            ->assertSee('4 animes');

        foreach ($statuses as $meta) {
            $component->assertSee($meta['title']);
        }
    }

    public function test_an_unknown_status_filter_is_ignored(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        Anime::factory()->create([
            'user_id' => $user->id,
            'title' => 'Anime Visivel',
            'status' => Anime::STATUS_WATCHING,
        ]);

        Livewire::withQueryParams(['status' => 'forged'])
            ->test(AnimeLibrary::class)
            ->assertSet('statusFilter', '')
            ->assertSee('Anime Visivel')
            ->assertSee('1 anime');

        Livewire::test(AnimeLibrary::class)
            ->set('statusFilter', 'forged')
            ->assertSet('statusFilter', '')
            ->assertSee('Anime Visivel')
            ->assertSee('1 anime');
    }

    public function test_filter_query_string_limits_results_and_empty_filter_can_be_cleared(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        Anime::factory()->create([
            'user_id' => $user->id,
            'title' => 'Anime Em Andamento',
            'status' => Anime::STATUS_WATCHING,
        ]);
        Anime::factory()->create([
            'user_id' => $user->id,
            'title' => 'Anime Finalizado',
            'status' => Anime::STATUS_COMPLETED,
            'current_episode' => 12,
            'total_episodes' => 12,
        ]);

        $component = Livewire::withQueryParams(['status' => 'completed'])
            ->test(AnimeLibrary::class)
            ->assertSet('statusFilter', 'completed')
            ->assertSee('Anime Finalizado')
            ->assertDontSee('Anime Em Andamento');

        $component->set('statusFilter', 'dropped')
            ->assertSee('Nenhum anime neste filtro')
            ->assertSee('Ver todos os animes')
            ->assertSee('0 animes')
            ->assertDontSee('Sua biblioteca está vazia');

        $component->set('statusFilter', '')
            ->assertSee('Anime Finalizado')
            ->assertSee('Anime Em Andamento')
            ->assertSee('2 animes')
            ->assertDontSee('Nenhum anime neste filtro');
    }

    public function test_changing_the_filter_resets_pagination_to_the_first_page(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        foreach (range(1, 8) as $i) {
            Anime::factory()->create([
                'user_id' => $user->id,
                'title' => sprintf('Assistindo %02d', $i),
                'status' => Anime::STATUS_WATCHING,
            ]);
            Anime::factory()->create([
                'user_id' => $user->id,
                'title' => sprintf('Concluido %02d', $i),
                'status' => Anime::STATUS_COMPLETED,
                'current_episode' => 12,
                'total_episodes' => 12,
            ]);
        }

        $component = Livewire::test(AnimeLibrary::class)
            ->assertSee('16 animes')
            ->assertSee('Página 1 de 3')
            ->assertSee('Assistindo 01')
            ->assertDontSee('Assistindo 07');

        $component->call('nextPage')
            ->assertSee('Página 2 de 3')
            ->assertSee('Assistindo 07')
            ->assertDontSee('Assistindo 01');

        $component->set('statusFilter', 'completed')
            ->assertSee('8 animes')
            ->assertSee('Página 1 de 2')
            ->assertSee('Concluido 01')
            ->assertSee('Concluido 06')
            ->assertDontSee('Concluido 07')
            ->assertDontSee('Assistindo 01');

        $component->call('nextPage')
            ->assertSee('Página 2 de 2')
            ->assertSee('Concluido 07')
            ->assertSee('Concluido 08')
            ->assertDontSee('Concluido 01');

        $component->call('previousPage')
            ->assertSee('Página 1 de 2')
            ->assertSee('Concluido 01')
            ->assertDontSee('Concluido 08');
    }

    public function test_pagination_is_scoped_to_the_user_and_ignores_removed_animes(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $this->actingAs($user);

        foreach (range(1, 7) as $i) {
            Anime::factory()->create([
                'user_id' => $user->id,
                'title' => sprintf('Meu Anime %02d', $i),
                'status' => Anime::STATUS_WATCHING,
            ]);
        }

        foreach (range(1, 4) as $i) {
            Anime::factory()->create([
                'user_id' => $otherUser->id,
                'title' => sprintf('Outro Anime %02d', $i),
                'status' => Anime::STATUS_WATCHING,
            ]);
        }

        $removed = Anime::factory()->create([
            'user_id' => $user->id,
            'title' => 'Meu Anime Removido',
            'status' => Anime::STATUS_WATCHING,
        ]);
        $removed->delete();

        $component = Livewire::test(AnimeLibrary::class)
            ->assertSee('7 animes')
            ->assertSee('Página 1 de 2')
            ->assertSee('Meu Anime 01')
            ->assertSee('Meu Anime 06')
            ->assertDontSee('Meu Anime 07')
            ->assertDontSee('Outro Anime 01')
            ->assertDontSee('Meu Anime Removido');

        $this->assertSame(6, substr_count($component->html(), 'wire:key="anime-card-'));

        $component->call('nextPage')
            ->assertSee('Página 2 de 2')
            ->assertSee('Meu Anime 07')
            ->assertDontSee('Meu Anime 01')
            ->assertDontSee('Outro Anime 01')
            ->assertDontSee('Meu Anime Removido');

        $this->assertSame(1, substr_count($component->html(), 'wire:key="anime-card-'));
    }

    public function test_anime_saved_event_refreshes_the_library(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $component = Livewire::test(AnimeLibrary::class)
            ->assertSee('Sua biblioteca está vazia');

        Anime::factory()->create([
            'user_id' => $user->id,
            'title' => 'Anime Recem Salvo',
            'status' => Anime::STATUS_WATCHING,
        ]);

        $component->dispatch('anime-saved')
            ->assertSee('Anime Recem Salvo')
            ->assertSee('1 anime')
            ->assertDontSee('Sua biblioteca está vazia');
    }

    public function test_episode_update_clamps_progress_and_syncs_status_automatically(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $anime = Anime::factory()->create([
            'user_id' => $user->id,
            'title' => 'Anime Editavel',
            'status' => Anime::STATUS_WATCHING,
            'current_episode' => 3,
            'total_episodes' => 12,
        ]);

        $component = Livewire::test(AnimeLibrary::class);

        $component->call('updateEpisode', $anime->id, 99)
            ->assertHasNoErrors()
            ->assertSeeHtml('value="12"');

        $anime->refresh();
        $this->assertSame(12, $anime->current_episode);
        $this->assertSame(Anime::STATUS_COMPLETED, $anime->status);
        $this->assertNull($anime->previous_episode);

        $component->call('updateEpisode', $anime->id, 4)
            ->assertHasNoErrors()
            ->assertSeeHtml('value="4"');

        $anime->refresh();
        $this->assertSame(4, $anime->current_episode);
        $this->assertSame(Anime::STATUS_WATCHING, $anime->status);

        $component->call('updateEpisode', $anime->id, -3)
            ->assertHasNoErrors()
            ->assertSeeHtml('value="0"');

        $anime->refresh();
        $this->assertSame(0, $anime->current_episode);
        $this->assertSame(Anime::STATUS_PLAN_TO_WATCH, $anime->status);

        $component->call('updateEpisode', $anime->id, 2)
            ->assertHasNoErrors()
            ->assertSeeHtml('value="2"');

        $anime->refresh();
        $this->assertSame(2, $anime->current_episode);
        $this->assertSame(Anime::STATUS_WATCHING, $anime->status);
    }

    public function test_removing_an_anime_soft_deletes_it_and_dispatches_a_toast(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $anime = Anime::factory()->create([
            'user_id' => $user->id,
            'title' => 'Anime Para Remover',
            'status' => Anime::STATUS_WATCHING,
        ]);

        Livewire::test(AnimeLibrary::class)
            ->assertSee('Anime Para Remover')
            ->call('remove', $anime->id)
            ->assertDispatched('toast')
            ->assertDontSee('Anime Para Remover')
            ->assertSee('Sua biblioteca está vazia');

        $this->assertSoftDeleted('animes', ['id' => $anime->id]);
    }

    public function test_a_user_cannot_update_episodes_or_remove_another_users_anime(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $this->actingAs($intruder);

        $anime = Anime::factory()->create([
            'user_id' => $owner->id,
            'title' => 'Anime Protegido',
            'status' => Anime::STATUS_WATCHING,
            'current_episode' => 4,
            'total_episodes' => 12,
        ]);

        Livewire::test(AnimeLibrary::class)
            ->assertDontSee('Anime Protegido')
            ->call('updateEpisode', $anime->id, 9)
            ->assertHasNoErrors()
            ->call('remove', $anime->id)
            ->assertHasNoErrors()
            ->assertDontSee('Anime Protegido');

        $anime->refresh();
        $this->assertSame(4, $anime->current_episode);
        $this->assertSame(Anime::STATUS_WATCHING, $anime->status);
        $this->assertNotSoftDeleted('animes', ['id' => $anime->id]);
    }
}

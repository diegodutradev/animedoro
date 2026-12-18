<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Timer;
use App\Models\Anime;
use App\Models\FocusSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TimerTest extends TestCase
{
    use RefreshDatabase;

    public function test_starting_a_focus_session_requires_an_available_anime(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        Livewire::test(Timer::class)
            ->call('start')
            ->assertRedirect('/animes');

        $this->assertDatabaseCount('focus_sessions', 0);
    }

    public function test_starting_a_focus_session_creates_a_hard_session_by_default(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        Anime::factory()->create(['user_id' => $user->id, 'status' => Anime::STATUS_WATCHING]);

        Livewire::test(Timer::class)
            ->call('start')
            ->assertSet('status', 'in_progress')
            ->assertSet('activeMode', 'hard')
            ->assertSet('plannedMinutes', 60);

        $this->assertDatabaseHas('focus_sessions', [
            'user_id' => $user->id,
            'mode' => 'hard',
            'planned_minutes' => 60,
        ]);
    }

    public function test_starting_an_easy_session_uses_forty_minutes_and_locks_the_mode(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        Anime::factory()->create(['user_id' => $user->id, 'status' => Anime::STATUS_WATCHING]);

        Livewire::test(Timer::class)
            ->set('selectedMode', 'easy')
            ->assertSet('plannedMinutes', 40)
            ->call('start')
            ->assertSet('status', 'in_progress')
            ->assertSet('activeMode', 'easy')
            ->assertSet('plannedMinutes', 40);

        $this->assertDatabaseHas('focus_sessions', [
            'user_id' => $user->id,
            'mode' => 'easy',
            'planned_minutes' => 40,
        ]);
    }

    public function test_an_invalid_mode_is_rejected_before_creating_a_session(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        Anime::factory()->create(['user_id' => $user->id, 'status' => Anime::STATUS_WATCHING]);

        Livewire::test(Timer::class)
            ->set('selectedMode', 'turbo')
            ->call('start')
            ->assertHasErrors(['selectedMode']);

        $this->assertDatabaseCount('focus_sessions', 0);
    }

    public function test_an_active_easy_session_restores_its_mode_on_mount(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        FocusSession::create([
            'user_id' => $user->id,
            'started_at' => now()->subMinutes(5),
            'planned_minutes' => 40,
            'mode' => 'easy',
            'status' => FocusSession::STATUS_IN_PROGRESS,
        ]);

        Livewire::test(Timer::class)
            ->assertSet('status', 'in_progress')
            ->assertSet('selectedMode', 'easy')
            ->assertSet('activeMode', 'easy')
            ->assertSet('plannedMinutes', 40);
    }

    public function test_an_easy_session_completes_after_forty_minutes(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $startedAt = now()->subMinutes(41)->startOfSecond();

        $session = FocusSession::create([
            'user_id' => $user->id,
            'started_at' => $startedAt,
            'planned_minutes' => 40,
            'mode' => 'easy',
            'status' => FocusSession::STATUS_IN_PROGRESS,
        ]);

        Livewire::test(Timer::class)
            ->call('complete')
            ->assertSet('status', 'awaiting_reward');

        $this->assertSame(
            $startedAt->copy()->addMinutes(40)->toDateTimeString(),
            $session->fresh()->ended_at->toDateTimeString(),
        );
    }

    public function test_cancelling_an_easy_session_restores_its_mode_even_if_the_client_changes_it(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        FocusSession::create([
            'user_id' => $user->id,
            'started_at' => now()->subMinutes(5),
            'planned_minutes' => 40,
            'mode' => 'easy',
            'status' => FocusSession::STATUS_IN_PROGRESS,
        ]);

        Livewire::test(Timer::class)
            ->set('selectedMode', 'hard')
            ->call('cancel')
            ->assertSet('status', 'idle')
            ->assertSet('selectedMode', 'easy')
            ->assertSet('plannedMinutes', 40);
    }

    public function test_cancelling_persists_the_partial_time(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        Anime::factory()->create(['user_id' => $user->id, 'status' => Anime::STATUS_WATCHING]);

        $component = Livewire::test(Timer::class)->call('start');
        $sessionId = $component->get('sessionId');

        $component->call('cancel')->assertSet('status', 'idle');

        $this->assertDatabaseHas('focus_sessions', [
            'id' => $sessionId,
            'status' => 'cancelled',
        ]);
    }

    public function test_registering_an_episode_requires_a_completed_session(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $anime = Anime::factory()->create([
            'user_id' => $user->id,
            'current_episode' => 0,
            'total_episodes' => 12,
            'status' => Anime::STATUS_WATCHING,
        ]);

        $component = Livewire::test(Timer::class)->call('start');
        $sessionId = $component->get('sessionId');

        $component
            ->set('selectedAnimeId', $anime->id)
            ->set('episodeNumber', 1)
            ->call('registerEpisode')
            ->assertHasErrors(['selectedAnimeId']);

        $this->assertSame(0, $anime->fresh()->current_episode);
        $this->assertDatabaseHas('focus_sessions', [
            'id' => $sessionId,
            'status' => FocusSession::STATUS_IN_PROGRESS,
            'anime_id' => null,
            'episode_watched' => null,
        ]);
    }

    public function test_registering_an_episode_after_completion_claims_the_session(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $anime = Anime::factory()->create([
            'user_id' => $user->id,
            'current_episode' => 0,
            'total_episodes' => 12,
            'status' => Anime::STATUS_WATCHING,
        ]);

        $session = FocusSession::create([
            'user_id' => $user->id,
            'started_at' => now()->subMinutes(61),
            'planned_minutes' => 60,
            'status' => FocusSession::STATUS_IN_PROGRESS,
        ]);

        $component = Livewire::test(Timer::class)->call('complete');

        $component->assertSet('status', 'awaiting_reward');

        $component
            ->set('selectedAnimeId', $anime->id)
            ->set('episodeNumber', 1)
            ->call('registerEpisode')
            ->assertSet('status', 'idle')
            ->assertHasNoErrors();

        $this->assertSame(1, $anime->fresh()->current_episode);
        $this->assertDatabaseHas('focus_sessions', [
            'id' => $session->id,
            'status' => FocusSession::STATUS_COMPLETED,
            'anime_id' => $anime->id,
            'episode_watched' => 1,
        ]);
        $this->assertNotNull($session->fresh()->reward_claimed_at);
    }

    public function test_registering_an_episode_from_another_users_library_is_rejected(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $this->actingAs($user);

        $otherAnime = Anime::factory()->create([
            'user_id' => $otherUser->id,
            'current_episode' => 2,
            'total_episodes' => 12,
            'status' => Anime::STATUS_WATCHING,
        ]);

        $session = FocusSession::create([
            'user_id' => $user->id,
            'started_at' => now()->subMinutes(61),
            'planned_minutes' => 60,
            'status' => FocusSession::STATUS_COMPLETED,
            'ended_at' => now(),
        ]);

        Livewire::test(Timer::class)
            ->set('selectedAnimeId', $otherAnime->id)
            ->set('episodeNumber', 3)
            ->call('registerEpisode')
            ->assertHasErrors(['selectedAnimeId']);

        $this->assertSame(2, $otherAnime->fresh()->current_episode);
        $this->assertDatabaseHas('focus_sessions', [
            'id' => $session->id,
            'anime_id' => null,
            'episode_watched' => null,
        ]);
    }

    public function test_registering_an_episode_above_the_total_is_rejected(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $anime = Anime::factory()->create([
            'user_id' => $user->id,
            'current_episode' => 0,
            'total_episodes' => 12,
            'status' => Anime::STATUS_WATCHING,
        ]);

        $session = FocusSession::create([
            'user_id' => $user->id,
            'started_at' => now()->subMinutes(61),
            'planned_minutes' => 60,
            'status' => FocusSession::STATUS_COMPLETED,
            'ended_at' => now(),
        ]);

        Livewire::test(Timer::class)
            ->set('selectedAnimeId', $anime->id)
            ->set('episodeNumber', 13)
            ->call('registerEpisode')
            ->assertHasErrors(['selectedAnimeId']);

        $this->assertSame(0, $anime->fresh()->current_episode);
        $this->assertDatabaseHas('focus_sessions', [
            'id' => $session->id,
            'anime_id' => null,
            'episode_watched' => null,
        ]);
    }

    public function test_cancelling_a_completed_session_does_not_revert_it(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $endedAt = now()->subMinutes(5);

        $session = FocusSession::create([
            'user_id' => $user->id,
            'started_at' => now()->subHour(),
            'planned_minutes' => 60,
            'status' => FocusSession::STATUS_COMPLETED,
            'ended_at' => $endedAt,
        ]);

        Livewire::test(Timer::class)
            ->call('cancel')
            ->assertSet('status', 'idle');

        $session->refresh();

        $this->assertSame(FocusSession::STATUS_COMPLETED, $session->status);
        $this->assertSame($endedAt->toDateTimeString(), $session->ended_at->toDateTimeString());
    }

    public function test_pausing_twice_does_not_overwrite_the_pause_start(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        Anime::factory()->create(['user_id' => $user->id, 'status' => Anime::STATUS_WATCHING]);

        $component = Livewire::test(Timer::class)->call('start');
        $sessionId = $component->get('sessionId');

        $component->call('pause');

        $pausedAt = FocusSession::find($sessionId)->paused_at;

        $component->call('pause');

        $this->assertSame(
            $pausedAt->toDateTimeString(),
            FocusSession::find($sessionId)->paused_at->toDateTimeString()
        );
    }

    public function test_resuming_a_deleted_session_does_not_throw_and_resets_the_timer(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        Anime::factory()->create(['user_id' => $user->id, 'status' => Anime::STATUS_WATCHING]);

        $session = FocusSession::create([
            'user_id' => $user->id,
            'started_at' => now()->subMinutes(10),
            'planned_minutes' => 60,
            'status' => FocusSession::STATUS_IN_PROGRESS,
            'paused_at' => now()->subMinutes(2),
        ]);

        $component = Livewire::test(Timer::class)->assertSet('isPaused', true);

        $session->delete();

        $component
            ->call('resume')
            ->assertSet('status', 'idle')
            ->assertSet('sessionId', null)
            ->assertDispatched('toast');
    }

    public function test_skipping_a_reward_persists_the_skip_and_stops_suggesting_the_session(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $session = FocusSession::create([
            'user_id' => $user->id,
            'started_at' => now()->subMinutes(61),
            'planned_minutes' => 60,
            'status' => FocusSession::STATUS_COMPLETED,
            'ended_at' => now()->subMinute(),
        ]);

        Livewire::test(Timer::class)
            ->assertSet('status', 'awaiting_reward')
            ->call('skipReward')
            ->assertSet('status', 'idle');

        $this->assertNotNull($session->fresh()->reward_skipped_at);

        Livewire::test(Timer::class)->assertSet('status', 'idle');
    }

    public function test_a_soft_deleted_anime_is_not_suggested_as_reward(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $anime = Anime::factory()->create([
            'user_id' => $user->id,
            'current_episode' => 2,
            'total_episodes' => 12,
            'status' => Anime::STATUS_WATCHING,
        ]);

        FocusSession::create([
            'user_id' => $user->id,
            'anime_id' => $anime->id,
            'episode_watched' => 2,
            'started_at' => now()->subHours(2),
            'planned_minutes' => 60,
            'status' => FocusSession::STATUS_COMPLETED,
            'ended_at' => now()->subHour(),
        ]);

        // Recompensa nova pendente: o timer deve tentar sugerir o último anime,
        // mas o anime anterior foi removido e não pode reaparecer.
        FocusSession::create([
            'user_id' => $user->id,
            'started_at' => now()->subMinutes(61),
            'planned_minutes' => 60,
            'status' => FocusSession::STATUS_COMPLETED,
            'ended_at' => now()->subMinute(),
        ]);

        $anime->delete();

        Livewire::test(Timer::class)
            ->assertSet('status', 'awaiting_reward')
            ->assertSet('selectedAnimeId', null);
    }

    public function test_completion_records_the_deadline_instead_of_the_click_time(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $startedAt = now()->subHours(3)->startOfSecond();
        $session = FocusSession::create([
            'user_id' => $user->id,
            'started_at' => $startedAt,
            'planned_minutes' => 60,
            'status' => FocusSession::STATUS_IN_PROGRESS,
        ]);

        Livewire::test(Timer::class)
            ->call('complete')
            ->assertSet('status', 'awaiting_reward');

        $this->assertSame(
            $startedAt->copy()->addHour()->toDateTimeString(),
            $session->fresh()->ended_at->toDateTimeString(),
        );
    }

    public function test_reward_modal_suggests_the_last_available_anime_and_shows_covers(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $animeA = Anime::factory()->create([
            'user_id' => $user->id,
            'title' => 'Anime A',
            'image_url' => 'https://cdn.example.test/capa-a.jpg',
            'current_episode' => 1,
            'total_episodes' => 12,
            'status' => Anime::STATUS_WATCHING,
        ]);
        $animeB = Anime::factory()->create([
            'user_id' => $user->id,
            'title' => 'Anime B',
            'image_url' => 'https://cdn.example.test/capa-b.jpg',
            'current_episode' => 4,
            'total_episodes' => 24,
            'status' => Anime::STATUS_WATCHING,
        ]);

        FocusSession::create([
            'user_id' => $user->id,
            'anime_id' => $animeB->id,
            'episode_watched' => 4,
            'reward_claimed_at' => now()->subHours(2),
            'started_at' => now()->subHours(3),
            'planned_minutes' => 60,
            'status' => FocusSession::STATUS_COMPLETED,
            'ended_at' => now()->subHours(2),
        ]);

        FocusSession::create([
            'user_id' => $user->id,
            'started_at' => now()->subMinutes(61),
            'planned_minutes' => 60,
            'mode' => 'easy',
            'status' => FocusSession::STATUS_COMPLETED,
            'ended_at' => now()->subMinute(),
        ]);

        Livewire::test(Timer::class)
            ->assertSet('status', 'awaiting_reward')
            ->assertSet('selectedAnimeId', $animeB->id)
            ->assertSet('episodeNumber', 5)
            ->assertSee('Hora do anime!')
            ->assertSee('Anime A')
            ->assertSee('Anime B')
            ->assertSee('https://cdn.example.test/capa-a.jpg')
            ->assertSee('https://cdn.example.test/capa-b.jpg')
            ->assertSee('Registrar episódio 5')
            ->assertSeeHtml('wire:click="selectAnime('.$animeA->id.')"')
            ->assertSeeHtml('aria-pressed="true"');
    }

    public function test_reward_suggestion_falls_back_to_the_first_available_anime_when_last_is_completed(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $finished = Anime::factory()->create([
            'user_id' => $user->id,
            'title' => 'Anime Concluído',
            'current_episode' => 12,
            'total_episodes' => 12,
            'status' => Anime::STATUS_COMPLETED,
        ]);
        $available = Anime::factory()->create([
            'user_id' => $user->id,
            'title' => 'Anime Disponível',
            'current_episode' => 2,
            'total_episodes' => 12,
            'status' => Anime::STATUS_WATCHING,
        ]);

        FocusSession::create([
            'user_id' => $user->id,
            'anime_id' => $finished->id,
            'episode_watched' => 12,
            'reward_claimed_at' => now()->subHours(2),
            'started_at' => now()->subHours(3),
            'planned_minutes' => 60,
            'status' => FocusSession::STATUS_COMPLETED,
            'ended_at' => now()->subHours(2),
        ]);

        FocusSession::create([
            'user_id' => $user->id,
            'started_at' => now()->subMinutes(61),
            'planned_minutes' => 60,
            'status' => FocusSession::STATUS_COMPLETED,
            'ended_at' => now()->subMinute(),
        ]);

        Livewire::test(Timer::class)
            ->assertSet('status', 'awaiting_reward')
            ->assertSet('selectedAnimeId', $available->id)
            ->assertSet('episodeNumber', 3)
            ->assertSee('Anime Disponível')
            ->assertDontSee('Anime Concluído');
    }

    public function test_selecting_an_anime_updates_the_episode_and_rejects_ineligible_animes(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $this->actingAs($user);

        $watching = Anime::factory()->create([
            'user_id' => $user->id,
            'title' => 'Em andamento',
            'current_episode' => 5,
            'total_episodes' => 12,
            'status' => Anime::STATUS_WATCHING,
        ]);
        $planned = Anime::factory()->create([
            'user_id' => $user->id,
            'title' => 'Na fila',
            'current_episode' => 0,
            'total_episodes' => null,
            'status' => Anime::STATUS_PLAN_TO_WATCH,
        ]);
        $completed = Anime::factory()->create([
            'user_id' => $user->id,
            'title' => 'Já concluído',
            'current_episode' => 12,
            'total_episodes' => 12,
            'status' => Anime::STATUS_COMPLETED,
        ]);
        $dropped = Anime::factory()->create([
            'user_id' => $user->id,
            'title' => 'Abandonado',
            'current_episode' => 2,
            'total_episodes' => 12,
            'status' => Anime::STATUS_DROPPED,
        ]);
        $foreign = Anime::factory()->create([
            'user_id' => $otherUser->id,
            'title' => 'De outro usuário',
            'status' => Anime::STATUS_WATCHING,
        ]);

        FocusSession::create([
            'user_id' => $user->id,
            'started_at' => now()->subMinutes(61),
            'planned_minutes' => 60,
            'status' => FocusSession::STATUS_COMPLETED,
            'ended_at' => now()->subMinute(),
        ]);

        $component = Livewire::test(Timer::class)
            ->assertSet('status', 'awaiting_reward')
            ->assertSet('selectedAnimeId', $watching->id)
            ->assertSet('episodeNumber', 6);

        $component
            ->call('selectAnime', $planned->id)
            ->assertSet('selectedAnimeId', $planned->id)
            ->assertSet('episodeNumber', 1)
            ->assertHasNoErrors();

        $component
            ->call('adjustEpisode', 3)
            ->assertSet('episodeNumber', 4);

        // Clicar de novo no anime já escolhido preserva o episódio ajustado.
        $component
            ->call('selectAnime', $planned->id)
            ->assertSet('episodeNumber', 4);

        foreach ([$completed->id, $dropped->id, $foreign->id, 999999] as $invalidId) {
            $component
                ->call('selectAnime', $invalidId)
                ->assertSet('selectedAnimeId', $planned->id)
                ->assertSet('episodeNumber', 4)
                ->assertHasErrors(['selectedAnimeId']);
        }

        $component->assertDontSee('Já concluído');
        $component->assertDontSee('Abandonado');
        $component->assertDontSee('De outro usuário');
    }

    public function test_adjusting_the_episode_respects_bounds_and_can_restore_the_suggestion(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $anime = Anime::factory()->create([
            'user_id' => $user->id,
            'current_episode' => 2,
            'total_episodes' => 12,
            'status' => Anime::STATUS_WATCHING,
        ]);

        FocusSession::create([
            'user_id' => $user->id,
            'started_at' => now()->subMinutes(61),
            'planned_minutes' => 60,
            'status' => FocusSession::STATUS_COMPLETED,
            'ended_at' => now()->subMinute(),
        ]);

        $component = Livewire::test(Timer::class)
            ->assertSet('selectedAnimeId', $anime->id)
            ->assertSet('episodeNumber', 3);

        $component
            ->call('adjustEpisode', -5)
            ->assertSet('episodeNumber', 1)
            ->call('adjustEpisode', -1)
            ->assertSet('episodeNumber', 1)
            ->call('adjustEpisode', 50)
            ->assertSet('episodeNumber', 12)
            ->call('adjustEpisode', 1)
            ->assertSet('episodeNumber', 12)
            ->assertSee('Usar episódio sugerido (3)')
            ->call('useSuggestedEpisode')
            ->assertSet('episodeNumber', 3);
    }

    public function test_selecting_an_anime_is_ignored_outside_the_reward_step(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $anime = Anime::factory()->create([
            'user_id' => $user->id,
            'status' => Anime::STATUS_WATCHING,
        ]);

        Livewire::test(Timer::class)
            ->assertSet('status', 'idle')
            ->call('selectAnime', $anime->id)
            ->assertSet('selectedAnimeId', null)
            ->assertSet('episodeNumber', null)
            ->assertHasNoErrors();
    }
}

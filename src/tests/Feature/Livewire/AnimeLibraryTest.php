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
}

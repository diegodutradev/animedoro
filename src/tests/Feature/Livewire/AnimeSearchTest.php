<?php

namespace Tests\Feature\Livewire;

use App\Livewire\AnimeSearch;
use App\Models\User;
use App\Repositories\Contracts\AnimeApiRepositoryInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Mockery;
use Tests\TestCase;

class AnimeSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_results_cannot_be_forged_from_the_client(): void
    {
        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::test(AnimeSearch::class)
            ->set('results', [[
                'mal_id' => 1,
                'title' => 'Anime Forjado',
                'total_episodes' => 9999,
            ]]);
    }

    public function test_saving_refetches_the_anime_from_the_api_instead_of_trusting_the_results_array(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $animeApi = Mockery::mock(AnimeApiRepositoryInterface::class);
        $animeApi->shouldReceive('findByMalId')->once()->with(1)->andReturn([
            'mal_id' => 1,
            'title' => 'Cowboy Bebop',
            'title_english' => 'Cowboy Bebop',
            'image_url' => 'https://example.com/cb.jpg',
            'total_episodes' => 26,
            'synopsis' => 'Bounty hunters in space.',
            'score' => 8.7,
            'studio' => 'Sunrise',
            'release_date' => '03/04/1998',
        ]);

        $this->app->instance(AnimeApiRepositoryInterface::class, $animeApi);

        Livewire::test(AnimeSearch::class)
            ->call('save', 1)
            ->assertHasNoErrors()
            ->assertDispatched('anime-saved');

        $this->assertDatabaseHas('animes', [
            'user_id' => $user->id,
            'mal_id' => 1,
            'title' => 'Cowboy Bebop',
            'status' => 'plan_to_watch',
        ]);
    }

    public function test_saving_an_anime_the_api_cannot_confirm_is_rejected(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $animeApi = Mockery::mock(AnimeApiRepositoryInterface::class);
        $animeApi->shouldReceive('findByMalId')->once()->with(999)->andReturnNull();

        $this->app->instance(AnimeApiRepositoryInterface::class, $animeApi);

        Livewire::test(AnimeSearch::class)
            ->call('save', 999)
            ->assertDispatched('toast', type: 'warning');

        $this->assertDatabaseCount('animes', 0);
    }

    public function test_searching_marks_results_already_in_the_library(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $animeApi = Mockery::mock(AnimeApiRepositoryInterface::class);
        $animeApi->shouldReceive('search')->once()->with('naruto')->andReturn([
            ['mal_id' => 1, 'title' => 'Naruto', 'image_url' => null, 'total_episodes' => 220],
        ]);
        $this->app->instance(AnimeApiRepositoryInterface::class, $animeApi);

        Livewire::test(AnimeSearch::class)
            ->set('query', 'naruto')
            ->assertSet('results', [
                ['mal_id' => 1, 'title' => 'Naruto', 'image_url' => null, 'total_episodes' => 220, 'already_added' => false],
            ]);
    }

    public function test_search_is_throttled_after_too_many_requests(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $animeApi = Mockery::mock(AnimeApiRepositoryInterface::class);
        $animeApi->shouldNotReceive('search');
        $this->app->instance(AnimeApiRepositoryInterface::class, $animeApi);

        $throttleKey = 'anime-search:'.$user->id;

        for ($attempt = 0; $attempt < 20; $attempt++) {
            RateLimiter::hit($throttleKey, 60);
        }

        Livewire::test(AnimeSearch::class)
            ->set('query', 'naruto')
            ->assertSet('results', [])
            ->assertDispatched('toast', type: 'warning');
    }

    public function test_the_search_throttle_is_scoped_per_user(): void
    {
        $throttled = User::factory()->create();
        $otherUser = User::factory()->create();

        for ($attempt = 0; $attempt < 20; $attempt++) {
            RateLimiter::hit('anime-search:'.$throttled->id, 60);
        }

        $this->actingAs($otherUser);

        $animeApi = Mockery::mock(AnimeApiRepositoryInterface::class);
        $animeApi->shouldReceive('search')->once()->with('bleach')->andReturn([]);
        $this->app->instance(AnimeApiRepositoryInterface::class, $animeApi);

        Livewire::test(AnimeSearch::class)
            ->set('query', 'bleach')
            ->assertSet('results', [])
            ->assertNotDispatched('toast');
    }
}

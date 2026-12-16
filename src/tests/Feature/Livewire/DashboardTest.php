<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Dashboard;
use App\Models\Anime;
use App\Models\FocusSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_sessions_without_a_cover_render_a_thumbnail_placeholder(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $anime = Anime::factory()->create([
            'user_id' => $user->id,
            'image_url' => 'https://example.com/cover.jpg',
        ]);

        FocusSession::create([
            'user_id' => $user->id,
            'anime_id' => $anime->id,
            'episode_watched' => 1,
            'started_at' => now()->subMinutes(60),
            'ended_at' => now(),
            'planned_minutes' => 60,
            'mode' => 'hard',
            'status' => FocusSession::STATUS_COMPLETED,
            'total_paused_seconds' => 0,
        ]);

        FocusSession::create([
            'user_id' => $user->id,
            'anime_id' => null,
            'started_at' => now()->subMinutes(45),
            'ended_at' => now()->subMinutes(34),
            'planned_minutes' => 60,
            'mode' => 'hard',
            'status' => FocusSession::STATUS_CANCELLED,
            'total_paused_seconds' => 0,
        ]);

        $html = Livewire::test(Dashboard::class)
            ->assertSee('sem anime vinculado')
            ->assertSee('https://example.com/cover.jpg')
            ->html();

        $this->assertSame(1, substr_count($html, 'data-thumbnail-placeholder'));
        $this->assertStringContainsString('w-8 h-11', $html);
    }
}

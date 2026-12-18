<?php

namespace Tests\Feature;

use App\Livewire\Login;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LoginLandingTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_presents_the_app_before_the_form(): void
    {
        Http::fake();

        $response = $this->get('/login');

        $response->assertOk()
            ->assertSee('Foco em blocos.')
            ->assertSee('Anime')
            ->assertSee('Entrar na minha conta')
            ->assertSee('href="#entrar"', false)
            ->assertSee('id="entrar"', false)
            ->assertSee('id="como-funciona"', false)
            ->assertSee('Easy (40 min)')
            ->assertSee('Hard (60 min)')
            ->assertSee('Próximas recompensas')
            ->assertSee('images/tomate-mistico.png')
            ->assertSee('images/tomate-mistico-256.png')
            ->assertSee('font-brand', false)
            ->assertSee('h-18 w-18', false)
            ->assertSeeLivewire(Login::class)
            ->assertDontSee('data-focus-active', false);

        Http::assertNothingSent();
    }

    public function test_login_page_loads_showcase_lazily_without_calling_anilist_initially(): void
    {
        Http::fake();

        $response = $this->get('/login');

        $response->assertOk()
            ->assertSee('showcase-skeleton')
            ->assertDontSee('marquee-track');

        Http::assertNothingSent();
    }

    public function test_authenticated_users_are_redirected_away_from_login(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/login')
            ->assertRedirect();
    }
}

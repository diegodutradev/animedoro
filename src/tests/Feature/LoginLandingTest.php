<?php

namespace Tests\Feature;

use App\Livewire\Login;
use App\Livewire\Register;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class LoginLandingTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_presents_the_app_and_the_registration_form(): void
    {
        Http::fake();

        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('Foco em blocos.')
            ->assertSee('Anime')
            ->assertSee('Criar minha conta')
            ->assertSee('Entrar na minha conta')
            ->assertSee('href="#criar-conta"', false)
            ->assertSee('id="criar-conta"', false)
            ->assertSee('href="'.route('login').'"', false)
            ->assertSee('id="como-funciona"', false)
            ->assertSee('Easy (40 min)')
            ->assertSee('Hard (60 min)')
            ->assertSee('Próximas recompensas')
            ->assertSee('images/tomate-mistico.png')
            ->assertSee('images/tomate-mistico-256.png')
            ->assertSee('font-brand', false)
            ->assertSee('h-18 w-18', false)
            ->assertSeeLivewire(Register::class)
            ->assertDontSeeLivewire(Login::class)
            ->assertDontSee('data-focus-active', false);

        Http::assertNothingSent();
    }

    public function test_landing_page_loads_showcase_lazily_without_calling_anilist_initially(): void
    {
        Http::fake();

        $this->get('/')
            ->assertOk()
            ->assertSee('showcase-skeleton')
            ->assertDontSee('marquee-track');

        Http::assertNothingSent();
    }

    public function test_existing_users_have_a_dedicated_login_page(): void
    {
        Http::fake();

        $response = $this->get('/login');

        $response->assertOk()
            ->assertSee('Entrar na sua conta')
            ->assertSeeLivewire(Login::class)
            ->assertDontSeeLivewire(Register::class)
            ->assertSee('href="'.route('home').'"', false)
            ->assertSee('href="'.route('home').'#criar-conta"', false)
            ->assertSee('Esqueceu a senha?');

        Http::assertNothingSent();
    }

    public function test_legacy_register_url_redirects_to_the_registration_section_on_the_landing(): void
    {
        $this->get('/register')->assertRedirect(route('home').'#criar-conta');
    }

    public function test_guests_can_register_through_the_livewire_actions_on_the_landing(): void
    {
        Http::fake();
        RateLimiter::clear('register:'.request()->ip());

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/wire:snapshot="([^"]+)"/', $html);

        preg_match_all('/wire:snapshot="([^"]+)"/', $html, $matches);

        $snapshot = null;

        foreach ($matches[1] as $encoded) {
            $decoded = json_decode(
                html_entity_decode($encoded, ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                true,
            );

            if (($decoded['memo']['name'] ?? null) === 'register') {
                $snapshot = $decoded;
                break;
            }
        }

        $this->assertNotNull($snapshot, 'O formulário de cadastro deveria estar na landing.');

        $response = $this->withHeader('X-Livewire', 'true')
            ->postJson('/livewire/update', [
                'components' => [[
                    'snapshot' => json_encode($snapshot),
                    'updates' => [
                        'name' => 'Nova Usuária',
                        'email' => 'nova@example.com',
                        'password' => 'senha-segura-123',
                        'password_confirmation' => 'senha-segura-123',
                    ],
                    'calls' => [
                        ['path' => '', 'method' => 'register', 'params' => []],
                    ],
                ]],
            ]);

        $response->assertOk();
        $this->assertDatabaseHas('users', ['email' => 'nova@example.com']);
    }

    public function test_authenticated_users_are_redirected_away_from_guest_pages(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/login')->assertRedirect('/');
        $this->actingAs($user)->get('/register')->assertRedirect('/');
    }
}

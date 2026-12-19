<?php

namespace Tests\Feature;

use App\Livewire\Register;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class HomeAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_see_the_public_landing_page_on_the_root(): void
    {
        Http::fake();

        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('Foco em blocos.')
            ->assertSeeLivewire(Register::class);

        Http::assertNothingSent();
    }

    public function test_verified_users_can_access_the_home_page(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $response = $this->actingAs($user)->get('/');

        $response->assertStatus(200);
    }
}

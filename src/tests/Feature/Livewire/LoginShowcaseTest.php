<?php

namespace Tests\Feature\Livewire;

use App\Livewire\LoginShowcase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class LoginShowcaseTest extends TestCase
{
    public function test_showcase_renders_anilist_covers_and_escapes_titles(): void
    {
        Http::fake([
            'graphql.anilist.co*' => Http::response([
                'data' => [
                    'Page' => [
                        'media' => [
                            [
                                'id' => 1,
                                'title' => ['romaji' => 'Cowboy Bebop', 'english' => 'Cowboy Bebop'],
                                'coverImage' => ['large' => 'https://example.com/cb.jpg'],
                            ],
                            [
                                'id' => 2,
                                'title' => ['romaji' => '<script>alert(1)</script>'],
                                'coverImage' => ['large' => 'https://example.com/x.jpg'],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        Livewire::test(LoginShowcase::class)
            ->assertSee('https://example.com/cb.jpg')
            ->assertSee('https://example.com/x.jpg')
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('marquee-track');
    }

    public function test_showcase_renders_empty_when_anilist_fails(): void
    {
        Http::fake([
            'graphql.anilist.co*' => Http::response(['errors' => [['message' => 'Down']]], 500),
        ]);

        Livewire::test(LoginShowcase::class)
            ->assertDontSee('marquee-track')
            ->assertDontSee('<img', false);
    }
}

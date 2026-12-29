<?php

namespace Tests\Feature;

use App\Exceptions\ShowcaseRefreshFailed;
use App\Jobs\RefreshShowcaseCovers;
use App\Services\AniListApiService;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class RefreshShowcaseCoversTest extends TestCase
{
    public function test_the_job_refreshes_the_showcase_cache_even_when_it_is_warm(): void
    {
        Http::fakeSequence('graphql.anilist.co*')
            ->push([
                'data' => ['Page' => ['media' => [[
                    'id' => 1,
                    'title' => ['english' => 'Primeira'],
                    'coverImage' => ['large' => 'https://example.com/1.jpg'],
                ]]]],
            ], 200)
            ->push([
                'data' => ['Page' => ['media' => [[
                    'id' => 2,
                    'title' => ['english' => 'Segunda'],
                    'coverImage' => ['large' => 'https://example.com/2.jpg'],
                ]]]],
            ], 200);

        $service = app(AniListApiService::class);

        $this->assertSame(
            [['title' => 'Primeira', 'image_url' => 'https://example.com/1.jpg']],
            $service->showcaseCovers()
        );
        $this->assertSame(
            [['title' => 'Primeira', 'image_url' => 'https://example.com/1.jpg']],
            $service->showcaseCovers()
        );

        RefreshShowcaseCovers::dispatchSync();

        $this->assertSame(
            [['title' => 'Segunda', 'image_url' => 'https://example.com/2.jpg']],
            $service->showcaseCovers()
        );
        Http::assertSentCount(2);
    }

    public function test_the_job_is_queued_on_the_default_queue(): void
    {
        Queue::fake();

        RefreshShowcaseCovers::dispatch();

        Queue::assertPushedOn('default', RefreshShowcaseCovers::class);
    }

    public function test_the_job_fails_on_anilist_error_but_keeps_the_landing_resilient(): void
    {
        Http::fake([
            'graphql.anilist.co*' => Http::response(['errors' => [['message' => 'Internal Server Error']]], 500),
        ]);

        try {
            RefreshShowcaseCovers::dispatchSync();
            $this->fail('O job deveria falhar para que a fila aplique o backoff e tente de novo.');
        } catch (ShowcaseRefreshFailed) {
            // Esperado: a fila reagenda o job com backoff.
        }

        // O cache de falha (5 min) evita nova chamada lenta a cada visita.
        $this->assertSame([], app(AniListApiService::class)->showcaseCovers());
        Http::assertSentCount(1);
    }

    public function test_the_refresh_job_and_maintenance_commands_are_scheduled(): void
    {
        $events = collect(app(Schedule::class)->events());

        $refresh = $events->first(
            fn ($event) => $event->description === RefreshShowcaseCovers::class
        );

        $this->assertNotNull($refresh);
        $this->assertSame('0 */6 * * *', $refresh->expression);
        $this->assertTrue($refresh->withoutOverlapping);

        $this->assertTrue($events->contains(
            fn ($event) => is_string($event->command)
                && str_contains($event->command, 'auth:clear-resets')
        ));
        $this->assertTrue($events->contains(
            fn ($event) => is_string($event->command)
                && str_contains($event->command, 'queue:prune-failed --hours=168')
        ));
    }
}

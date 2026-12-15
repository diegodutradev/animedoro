<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DatabaseIndexesTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_library_and_session_indexes_exist(): void
    {
        $this->assertIndexExists('animes', 'animes_user_id_status_index');
        $this->assertIndexExists('focus_sessions', 'focus_sessions_user_status_started_index');
        $this->assertIndexExists('focus_sessions', 'focus_sessions_user_status_ended_index');
        $this->assertIndexExists('focus_sessions', 'focus_sessions_status_ended_index');
    }

    private function assertIndexExists(string $table, string $index): void
    {
        $indexes = collect(DB::select("SHOW INDEX FROM {$table}"))
            ->pluck('Key_name')
            ->unique()
            ->all();

        $this->assertContains($index, $indexes, "O índice {$index} não existe em {$table}.");
    }
}

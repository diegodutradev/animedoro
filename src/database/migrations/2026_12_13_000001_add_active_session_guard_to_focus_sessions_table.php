<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Antes de criar a constraint, fecha sessões ativas duplicadas que
        // possam existir em bases antigas. Mantém a mais recente de cada
        // usuário e encerra as demais sem contar tempo ocioso nas métricas.
        DB::statement(<<<'SQL'
            UPDATE focus_sessions
            JOIN (
                SELECT id
                FROM (
                    SELECT id,
                           ROW_NUMBER() OVER (
                               PARTITION BY user_id
                               ORDER BY started_at DESC, id DESC
                           ) AS position
                    FROM focus_sessions
                    WHERE status = 'in_progress' AND user_id IS NOT NULL
                ) ranked
                WHERE position > 1
            ) duplicates ON duplicates.id = focus_sessions.id
            SET focus_sessions.status = 'cancelled',
                focus_sessions.ended_at = focus_sessions.started_at,
                focus_sessions.paused_at = NULL
        SQL);

        Schema::table('focus_sessions', function (Blueprint $table) {
            // Coluna gerada: vale 1 apenas para sessões em andamento.
            // O índice único permite várias linhas NULL (encerradas), mas
            // apenas uma linha ativa por usuário.
            $table->unsignedTinyInteger('active_slot')
                ->nullable()
                ->storedAs("case when status = 'in_progress' then 1 else null end")
                ->after('status');

            $table->unique(['user_id', 'active_slot'], 'focus_sessions_one_active_per_user');
        });
    }

    public function down(): void
    {
        Schema::table('focus_sessions', function (Blueprint $table) {
            // A FK de user_id pode estar apoiada no índice único; garante um
            // índice simples antes de removê-lo.
            $table->index('user_id', 'focus_sessions_user_id_index');
            $table->dropUnique('focus_sessions_one_active_per_user');
            $table->dropColumn('active_slot');
        });
    }
};

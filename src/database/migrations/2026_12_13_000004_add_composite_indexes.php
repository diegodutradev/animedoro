<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Os filtros e ordenações mais frequentes sempre partem de user_id.
        // Índices compostos evitam varrer a tabela inteira em biblioteca,
        // dashboard e histórico de sessões.
        Schema::table('animes', function (Blueprint $table) {
            $table->index(['user_id', 'status'], 'animes_user_id_status_index');
        });

        Schema::table('focus_sessions', function (Blueprint $table) {
            $table->index(
                ['user_id', 'status', 'started_at'],
                'focus_sessions_user_status_started_index',
            );
            // Cobre a busca da recompensa pendente e as métricas por ended_at.
            $table->index(
                ['user_id', 'status', 'ended_at'],
                'focus_sessions_user_status_ended_index',
            );
        });
    }

    public function down(): void
    {
        Schema::table('focus_sessions', function (Blueprint $table) {
            $table->dropIndex('focus_sessions_user_status_started_index');
            $table->dropIndex('focus_sessions_user_status_ended_index');
        });

        Schema::table('animes', function (Blueprint $table) {
            $table->dropIndex('animes_user_id_status_index');
        });
    }
};

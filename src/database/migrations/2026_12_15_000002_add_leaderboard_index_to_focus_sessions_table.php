<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // O ranking ignora o escopo por usuário: ele agrega todas as sessões
        // concluídas do mês. O índice global (status, ended_at) cobre esse filtro.
        Schema::table('focus_sessions', function (Blueprint $table) {
            $table->index(
                ['status', 'ended_at'],
                'focus_sessions_status_ended_index',
            );
        });
    }

    public function down(): void
    {
        Schema::table('focus_sessions', function (Blueprint $table) {
            $table->dropIndex('focus_sessions_status_ended_index');
        });
    }
};

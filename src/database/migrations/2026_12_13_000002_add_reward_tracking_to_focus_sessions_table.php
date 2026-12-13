<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('focus_sessions', function (Blueprint $table) {
            // Registra o desfecho da recompensa sem depender apenas de anime_id:
            // uma sessão pulada não deve voltar a ser sugerida no próximo mount.
            $table->timestamp('reward_claimed_at')->nullable()->after('episode_watched');
            $table->timestamp('reward_skipped_at')->nullable()->after('reward_claimed_at');
        });
    }

    public function down(): void
    {
        Schema::table('focus_sessions', function (Blueprint $table) {
            $table->dropColumn(['reward_claimed_at', 'reward_skipped_at']);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Os dados que já existiam (de antes da autenticação existir) passam
        // a pertencer ao primeiro usuário cadastrado.
        $firstUserId = DB::table('users')->orderBy('id')->value('id');

        if ($firstUserId) {
            DB::table('animes')->whereNull('user_id')->update(['user_id' => $firstUserId]);
            DB::table('focus_sessions')->whereNull('user_id')->update(['user_id' => $firstUserId]);
        }

        Schema::table('animes', function (Blueprint $table) {
            $table->dropUnique(['mal_id']);
            $table->unique(['user_id', 'mal_id']);
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::table('focus_sessions', function (Blueprint $table) {
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('animes', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropUnique(['user_id', 'mal_id']);
            $table->unique('mal_id');
        });

        Schema::table('focus_sessions', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
        });
    }
};
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('focus_sessions', function (Blueprint $table) {
            // O default cobre as sessões antigas, todas de 60 minutos.
            $table->enum('mode', ['easy', 'hard'])->default('hard')->after('planned_minutes');
        });
    }

    public function down(): void
    {
        Schema::table('focus_sessions', function (Blueprint $table) {
            $table->dropColumn('mode');
        });
    }
};

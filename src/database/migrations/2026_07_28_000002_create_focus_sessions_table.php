<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('focus_sessions', function (Blueprint $table) {
            $table->id();
            $table->dateTime('started_at');
            $table->dateTime('ended_at')->nullable();
            $table->unsignedInteger('planned_minutes')->default(60);
            $table->enum('status', ['in_progress', 'completed', 'cancelled'])->default('in_progress');
            $table->foreignId('anime_id')->nullable()->constrained('animes')->nullOnDelete();
            $table->unsignedInteger('episode_watched')->nullable();
            // Reservado para suporte multiusuário futuro — sem FK por enquanto.
            $table->unsignedBigInteger('user_id')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index('started_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('focus_sessions');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('animes', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('mal_id')->unique();
            $table->string('title');
            $table->string('title_english')->nullable();
            $table->string('image_url')->nullable();
            $table->unsignedInteger('total_episodes')->nullable();
            $table->unsignedInteger('current_episode')->default(0);
            $table->enum('status', ['watching', 'completed', 'dropped', 'plan_to_watch'])->default('watching');
            $table->text('synopsis')->nullable();
            $table->decimal('score', 3, 2)->nullable();
            // Reservado para suporte multiusuário futuro — sem FK por enquanto.
            $table->unsignedBigInteger('user_id')->nullable();
            $table->timestamps();

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('animes');
    }
};

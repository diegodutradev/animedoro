<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Conta técnica usada apenas para adotar registros órfãos anteriores ao
     * multiusuário. Não é exibida em nenhuma tela e não pode autenticar.
     */
    private const LEGACY_EMAIL = 'legacy-data@animedoro.invalid';

    public function up(): void
    {
        $hasOrphanAnimes = DB::table('animes')->whereNull('user_id')->exists();
        $hasOrphanSessions = DB::table('focus_sessions')->whereNull('user_id')->exists();

        if ($hasOrphanAnimes || $hasOrphanSessions) {
            $userId = $this->legacyUserId();

            DB::table('animes')
                ->whereNull('user_id')
                ->update(['user_id' => $userId]);

            DB::table('focus_sessions')
                ->whereNull('user_id')
                ->update(['user_id' => $userId]);
        }

        // A partir daqui todo anime/sessão pertence obrigatoriamente a alguém.
        Schema::table('animes', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable(false)->change();
        });

        Schema::table('focus_sessions', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        // O usuário técnico é mantido (e os dados continuam vinculados a ele)
        // para que o rollback não apague registros legados.
        Schema::table('focus_sessions', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->change();
        });

        Schema::table('animes', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->change();
        });
    }

    private function legacyUserId(): int
    {
        $id = DB::table('users')->where('email', self::LEGACY_EMAIL)->value('id');

        if ($id !== null) {
            return (int) $id;
        }

        return (int) DB::table('users')->insertGetId([
            'name' => 'Conta técnica (dados legados)',
            'email' => self::LEGACY_EMAIL,
            'email_verified_at' => null,
            // Senha aleatória e não divulgada: esta conta não tem login.
            'password' => Hash::make(Str::random(64)),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
};

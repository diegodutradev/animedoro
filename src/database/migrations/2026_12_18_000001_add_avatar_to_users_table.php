<?php

use App\Domain\Avatar;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // O default garante a constraint NOT NULL para inserções fora do
        // Eloquent; o fluxo normal (modelo User) sorteia um avatar válido.
        Schema::table('users', function (Blueprint $table) {
            $table->string('avatar', 20)->default(Avatar::default()->value)->after('show_in_ranking');
        });

        $keys = array_map(fn (Avatar $avatar) => $avatar->value, Avatar::cases());

        DB::table('users')
            ->select('id')
            ->orderBy('id')
            ->chunkById(100, function ($users) use ($keys) {
                foreach ($users as $user) {
                    DB::table('users')->where('id', $user->id)->update([
                        'avatar' => $keys[array_rand($keys)],
                    ]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('avatar');
        });
    }
};

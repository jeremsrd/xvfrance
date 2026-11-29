<?php

use App\Models\Player;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Clé de recherche des joueurs : prénom, nom et surnom sans accents ni casse (« raphael ibanez »),
 * pour que la recherche unique trouve « Ibañez » en tapant « ibanez ». Tenue à jour par le modèle.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('players', function (Blueprint $table) {
            $table->string('search_key', 200)->nullable()->index();
        });

        DB::table('players')->select(['id', 'first_name', 'last_name', 'nickname'])->orderBy('id')
            ->chunk(1000, function ($players) {
                foreach ($players as $player) {
                    DB::table('players')->where('id', $player->id)->update([
                        'search_key' => Player::makeSearchKey($player->first_name, $player->last_name, $player->nickname),
                    ]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('players', function (Blueprint $table) {
            $table->dropIndex(['search_key']);
            $table->dropColumn('search_key');
        });
    }
};

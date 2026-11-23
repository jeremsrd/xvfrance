<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Guido Petti Pagadizábal (Argentine, né le 17/11/1994) avait deux fiches : « Guido Petti » (feuilles 2019, 2024, 2026)
 * et « Guido Petti Pagadizábal » (2014-2021). Les feuilles JSON portent désormais le nom complet ; la fiche courte est
 * rattachée à la complète puis supprimée. Fiches retrouvées par leur nom : les id diffèrent entre local et production.
 */
return new class extends Migration
{
    public function up(): void
    {
        $argentina = DB::table('countries')->where('code', 'ARG')->value('id');
        $find = fn (string $lastName) => DB::table('players')
            ->where('country_id', $argentina)->where('first_name', 'Guido')->where('last_name', $lastName)->value('id');
        $short = $find('Petti');
        $full = $find('Petti Pagadizábal');
        if (! $short || ! $full) {
            return;
        }

        DB::transaction(function () use ($short, $full) {
            DB::table('match_lineups')->where('player_id', $short)->update(['player_id' => $full]);
            DB::table('match_events')->where('player_id', $short)->update(['player_id' => $full]);
            DB::table('match_substitutions')->where('player_off_id', $short)->update(['player_off_id' => $full]);
            DB::table('match_substitutions')->where('player_on_id', $short)->update(['player_on_id' => $full]);
            DB::table('player_clubs')->where('player_id', $short)->delete();
            DB::table('players')->where('id', $short)->delete();
        });
    }
};

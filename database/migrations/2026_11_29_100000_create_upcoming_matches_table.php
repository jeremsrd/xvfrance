<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Matches à venir (prochains_matches.csv) : reconstruits à chaque import, sans feuille de match
        Schema::create('upcoming_matches', function (Blueprint $table) {
            $table->id();
            $table->date('match_date');
            $table->time('kickoff_time')->nullable();  // heure de Paris
            $table->foreignId('opponent_id')->constrained('countries');
            $table->string('competition', 150)->nullable();
            $table->string('venue', 150)->nullable();
            $table->string('stage', 30)->nullable();  // valeur de MatchStage
            $table->timestamps();

            $table->index('match_date', 'idx_upcoming_matches_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('upcoming_matches');
    }
};

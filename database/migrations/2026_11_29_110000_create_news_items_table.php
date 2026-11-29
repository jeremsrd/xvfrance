<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Actus de l'accueil : générées à partir des feuilles de match (xv:generate-news) ou tirées des flux RSS (presse)
        Schema::create('news_items', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 30);  // valeur de NewsKind
            $table->string('title', 255);
            $table->string('detail', 255)->nullable();
            $table->string('url', 500);  // chemin interne pour les actus de la base, lien de l'article pour la presse
            $table->string('source', 100)->nullable();  // nom du média
            $table->dateTime('published_at');
            $table->foreignId('match_id')->nullable()->constrained('matches')->cascadeOnDelete();
            $table->foreignId('player_id')->nullable()->constrained('players')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['kind', 'url'], 'uniq_news_kind_url');
            $table->index('published_at', 'idx_news_published');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('news_items');
    }
};

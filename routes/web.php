<?php

use App\Http\Controllers\ClubController;
use App\Http\Controllers\CoachController;
use App\Http\Controllers\CompetitionController;
use App\Http\Controllers\CompetitionEditionController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MatchController;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\OpponentController;
use App\Http\Controllers\PlayerController;
use App\Http\Controllers\RecordController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\VenueController;
use App\Livewire\MatchList;
use App\Livewire\PlayerList;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/matches', MatchList::class)->name('matches.index');
Route::get('/matches/{rugbyMatch:slug}', [MatchController::class, 'show'])->name('matches.show');
Route::get('/joueurs', PlayerList::class)->name('players.index');
// Anciennes adresses de fiches fusionnées (doublons)
Route::permanentRedirect('/joueurs/guido-petti-131', '/joueurs/guido-petti-pagadizabal-6339');
Route::get('/joueurs/{player:slug}', [PlayerController::class, 'show'])->name('players.show');
Route::get('/clubs', [ClubController::class, 'index'])->name('clubs.index');
Route::get('/clubs/{club:slug}', [ClubController::class, 'show'])->name('clubs.show');
Route::get('/adversaires', [OpponentController::class, 'index'])->name('opponents.index');
Route::get('/adversaires/{country:code}', [OpponentController::class, 'show'])->name('opponents.show');
Route::get('/competitions', [CompetitionController::class, 'index'])->name('competitions.index');
Route::get('/competitions/{competition}', [CompetitionController::class, 'show'])->name('competitions.show');
Route::get('/competitions/editions/{competitionEdition}', [CompetitionEditionController::class, 'show'])->name('editions.show');
Route::get('/selectionneurs', [CoachController::class, 'index'])->name('coaches.index');
Route::get('/selectionneurs/{coach}', [CoachController::class, 'show'])->name('coaches.show');
Route::get('/records', [RecordController::class, 'index'])->name('records.index');
Route::get('/records/joueurs', [RecordController::class, 'players'])->name('records.players');
Route::get('/stades', [VenueController::class, 'index'])->name('venues.index');
Route::get('/stades/{venue:slug}', [VenueController::class, 'show'])->name('venues.show');
Route::get('/actus', [NewsController::class, 'index'])->name('news.index');
Route::get('/recherche', [SearchController::class, 'index'])->name('search');
Route::view('/mentions-legales', 'legal')->name('legal');
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');

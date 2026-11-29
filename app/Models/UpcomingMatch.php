<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Match à venir du XV de France (database/data/sources/prochains_matches.csv, xv:import-upcoming-matches) : il cesse
 * d'être « à venir » dès que sa feuille de match (même adversaire, date à ± 1 jour) est importée.
 */
class UpcomingMatch extends Model
{
    public const TIMEZONE = 'Europe/Paris';

    protected $fillable = ['match_date', 'kickoff_time', 'opponent_id', 'competition', 'venue', 'stage'];

    protected $casts = [
        'match_date' => 'date',
    ];

    public function opponent(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'opponent_id');
    }

    /** Le plus proche à partir d'hier (match du soir encore sans feuille), sans feuille de match en base */
    public static function next(): ?self
    {
        return self::with('opponent')
            ->whereDate('match_date', '>=', Carbon::today(self::TIMEZONE)->subDay()->toDateString())
            ->orderBy('match_date')
            ->orderBy('kickoff_time')
            ->get()
            ->first(fn (self $upcoming) => !RugbyMatch::where('opponent_id', $upcoming->opponent_id)
                ->whereDate('match_date', '>=', $upcoming->match_date->copy()->subDay()->toDateString())
                ->whereDate('match_date', '<=', $upcoming->match_date->copy()->addDay()->toDateString())
                ->exists());
    }

    /** Coup d'envoi (date + heure de Paris), null si l'heure n'est pas connue */
    public function kickoff(): ?Carbon
    {
        if (!$this->kickoff_time) {
            return null;
        }

        return Carbon::parse($this->match_date->format('Y-m-d') . ' ' . $this->kickoff_time, self::TIMEZONE);
    }
}

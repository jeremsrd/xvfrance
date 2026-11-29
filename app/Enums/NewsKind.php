<?php

namespace App\Enums;

enum NewsKind: string
{
    case RESULT = 'resultat';
    case DEBUT = 'premiere_selection';
    case RECORD = 'record';
    case PRESS = 'presse';

    /** Actu générée à partir des feuilles de match (supprimée et recréée par xv:generate-news) */
    public function isFromDatabase(): bool
    {
        return $this !== self::PRESS;
    }

    /** @return list<self> */
    public static function fromDatabase(): array
    {
        return array_values(array_filter(self::cases(), fn (self $kind) => $kind->isFromDatabase()));
    }
}

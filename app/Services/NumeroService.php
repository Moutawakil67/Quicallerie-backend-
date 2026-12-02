<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class NumeroService
{
    public static function generer(string $prefixe, string $table, int $agenceId): string
    {
        $annee = now()->format('Y');
        $pattern = "{$prefixe}-{$annee}-A{$agenceId}-%";

        $count = DB::table($table)
            ->where('numero', 'like', $pattern)
            ->count();

        $sequence = $count + 1;

        do {
            $numero = sprintf('%s-%s-A%d-%05d', $prefixe, $annee, $agenceId, $sequence);
            $exists = DB::table($table)->where('numero', $numero)->exists();
            $sequence++;
        } while ($exists);

        return $numero;
    }
}

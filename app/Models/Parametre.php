<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Parametre extends Model
{
    protected $fillable = [
        'cle',
        'valeur',
        'modifie_par_user_id',
    ];

    protected $hidden = ['id', 'modifie_par_user_id', 'updated_at'];

    public function user(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'modifie_par_user_id');
    }

    public static function get(string $cle, string $defaut = null): ?string
    {
        $parametre = static::where('cle', $cle)->first();

        return $parametre?->valeur ?? $defaut;
    }

    public static function getFloat(string $cle, float $defaut = 0.0): float
    {
        return (float) static::get($cle, $defaut);
    }

    public static function getInt(string $cle, int $defaut = 0): int
    {
        return (int) static::get($cle, $defaut);
    }
}
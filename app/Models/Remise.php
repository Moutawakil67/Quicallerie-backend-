<?php

namespace App\Models;

use App\Models\Concerns\FiltreParAgence;
use Illuminate\Database\Eloquent\Model;

class Remise extends Model
{
    use FiltreParAgence;

    protected $fillable = [
        'agence_id',
        'demandeur_user_id',
        'approbateur_user_id',
        'montant',
        'pourcentage',
        'motif',
        'statut',
        'decided_at',
    ];

    protected $casts = [
        'decided_at' => 'datetime',
        'montant' => 'integer',
        'pourcentage' => 'float',
    ];

    public function agence()
    {
        return $this->belongsTo(Agence::class);
    }

    public function demandeur()
    {
        return $this->belongsTo(User::class, 'demandeur_user_id');
    }

    public function approbateur()
    {
        return $this->belongsTo(User::class, 'approbateur_user_id');
    }

    public function vente()
    {
        return $this->hasOne(Vente::class);
    }
}

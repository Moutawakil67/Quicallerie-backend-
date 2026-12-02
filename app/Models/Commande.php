<?php

namespace App\Models;

use App\Models\Concerns\FiltreParAgence;
use Illuminate\Database\Eloquent\Model;

class Commande extends Model
{
    use FiltreParAgence;

    protected $fillable = [
        'numero',
        'fournisseur_id',
        'agence_id',
        'user_id',
        'date_commande',
        'statut',
    ];

    protected $casts = [
        'date_commande' => 'date',
    ];

    public function fournisseur()
    {
        return $this->belongsTo(Fournisseur::class);
    }

    public function agence()
    {
        return $this->belongsTo(Agence::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function lignes()
    {
        return $this->hasMany(LigneCommande::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BonLivraison extends Model
{
    protected $table = 'bons_livraison';

    protected $fillable = [
        'numero',
        'vente_id',
        'adresse_livraison',
        'nom_livreur',
        'chauffeur',
        'immatriculation',
        'frais_livraison',
        'statut',
        'date_livraison',
    ];

    protected $casts = [
        'frais_livraison' => 'integer',
        'date_livraison' => 'datetime',
    ];

    public function vente()
    {
        return $this->belongsTo(Vente::class);
    }
}

<?php

namespace App\Models;

use App\Models\Concerns\FiltreParAgence;
use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;

class Retour extends Model
{
    use HasUuid, FiltreParAgence;

    protected $fillable = [
        'uuid',
        'type',
        'produit_id',
        'agence_id',
        'user_id',
        'vente_id',
        'fournisseur_id',
        'quantite',
        'motif',
        'decision',
        'date_retour',
    ];

    protected $casts = [
        'quantite' => 'integer',
        'date_retour' => 'datetime',
    ];

    public function produit()
    {
        return $this->belongsTo(Produit::class);
    }

    public function agence()
    {
        return $this->belongsTo(Agence::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function vente()
    {
        return $this->belongsTo(Vente::class);
    }

    public function fournisseur()
    {
        return $this->belongsTo(Fournisseur::class);
    }
}

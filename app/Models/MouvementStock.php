<?php

namespace App\Models;

use App\Models\Concerns\FiltreParAgence;
use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;

class MouvementStock extends Model
{
    use HasUuid, FiltreParAgence;

    protected $table = 'mouvements_stock';

    const CREATED_AT = 'created_at';
    const UPDATED_AT = null;

    protected $fillable = [
        'uuid',
        'produit_id',
        'agence_id',
        'user_id',
        'type',
        'quantite',
        'origine',
        'categorie_motif',
        'motif',
        'vente_id',
        'retour_id',
        'ligne_commande_id',
        'transfert_id',
        'date_mouvement',
    ];

    protected $casts = [
        'quantite' => 'integer',
        'date_mouvement' => 'datetime',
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
}

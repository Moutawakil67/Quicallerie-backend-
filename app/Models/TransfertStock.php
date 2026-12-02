<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class TransfertStock extends Model
{
    protected $table = 'transferts_stock';

    protected $fillable = [
        'numero',
        'produit_id',
        'agence_source_id',
        'agence_destination_id',
        'quantite',
        'initie_par_user_id',
        'valide_par_user_id',
        'statut',
        'date_envoi',
        'date_reception',
    ];

    protected $casts = [
        'quantite' => 'integer',
        'date_envoi' => 'datetime',
        'date_reception' => 'datetime',
    ];

    public function produit()
    {
        return $this->belongsTo(Produit::class);
    }

    public function agenceSource()
    {
        return $this->belongsTo(Agence::class, 'agence_source_id');
    }

    public function agenceDestination()
    {
        return $this->belongsTo(Agence::class, 'agence_destination_id');
    }

    public function initiePar()
    {
        return $this->belongsTo(User::class, 'initie_par_user_id');
    }

    public function validePar()
    {
        return $this->belongsTo(User::class, 'valide_par_user_id');
    }

    public function scopeDansPerimetre(Builder $query, User $user): Builder
    {
        if ($user->estAdmin()) {
            return $query;
        }

        $agenceId = $user->agence_id ?? 0;

        return $query->where(function ($q) use ($agenceId) {
            $q->where('agence_source_id', $agenceId)
                ->orWhere('agence_destination_id', $agenceId);
        });
    }
}

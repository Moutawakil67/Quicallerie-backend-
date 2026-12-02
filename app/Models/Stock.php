<?php

namespace App\Models;

use App\Models\Concerns\FiltreParAgence;
use Illuminate\Database\Eloquent\Model;

class Stock extends Model
{
    use FiltreParAgence;

    protected $fillable = [
        'produit_id',
        'agence_id',
        'quantite',
        'quantite_reservee',
    ];

    protected $casts = [
        'quantite' => 'integer',
        'quantite_reservee' => 'integer',
    ];

    public function produit()
    {
        return $this->belongsTo(Produit::class);
    }

    public function agence()
    {
        return $this->belongsTo(Agence::class);
    }

    public function scopeDisponible($query)
    {
        return $query->whereColumn('quantite', '>', 'quantite_reservee');
    }

    public function disponible(): int
    {
        return max(0, $this->quantite - $this->quantite_reservee);
    }
}

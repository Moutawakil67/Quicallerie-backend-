<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LigneReservation extends Model
{
    protected $table = 'lignes_reservation';

    protected $fillable = [
        'reservation_id',
        'produit_id',
        'quantite',
    ];

    protected $casts = [
        'quantite' => 'integer',
    ];

    public function reservation()
    {
        return $this->belongsTo(Reservation::class);
    }

    public function produit()
    {
        return $this->belongsTo(Produit::class);
    }
}

<?php

namespace App\Models;

use App\Models\Concerns\FiltreParAgence;
use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;

class Reservation extends Model
{
    use HasUuid, FiltreParAgence;

    protected $fillable = [
        'uuid',
        'numero',
        'agence_id',
        'client_id',
        'user_id',
        'date_reservation',
        'date_expiration',
        'statut',
        'liberee_par_user_id',
        'liberee_at',
    ];

    protected $casts = [
        'date_reservation' => 'datetime',
        'date_expiration' => 'datetime',
        'liberee_at' => 'datetime',
    ];

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function libereePar()
    {
        return $this->belongsTo(User::class, 'liberee_par_user_id');
    }

    public function agence()
    {
        return $this->belongsTo(Agence::class);
    }

    public function lignes()
    {
        return $this->hasMany(LigneReservation::class);
    }

    public function vente()
    {
        return $this->hasOne(Vente::class);
    }
}

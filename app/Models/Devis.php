<?php

namespace App\Models;

use App\Models\Concerns\FiltreParAgence;
use Illuminate\Database\Eloquent\Model;

class Devis extends Model
{
    use FiltreParAgence;

    protected $table = 'devis';

    protected $fillable = [
        'numero',
        'agence_id',
        'user_id',
        'client_id',
        'date_devis',
        'date_validite',
        'montant_total',
        'statut',
    ];

    protected $casts = [
        'date_devis' => 'date',
        'date_validite' => 'date',
        'montant_total' => 'integer',
    ];

    public function agence()
    {
        return $this->belongsTo(Agence::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function lignes()
    {
        return $this->hasMany(LigneDevis::class);
    }

    public function vente()
    {
        return $this->hasOne(Vente::class);
    }
}

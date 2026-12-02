<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;

class Client extends Model
{
    use HasUuid;

    protected $fillable = [
        'uuid',
        'nom',
        'telephone',
        'adresse',
        'type',
        'actif',
    ];

    protected $casts = [
        'actif' => 'boolean',
    ];

    public function ventes()
    {
        return $this->hasMany(Vente::class);
    }

    public function reservations()
    {
        return $this->hasMany(Reservation::class);
    }

    public function devis()
    {
        return $this->hasMany(Devis::class);
    }

    public function scopeActif($query)
    {
        return $query->where('actif', true);
    }
}

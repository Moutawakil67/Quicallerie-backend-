<?php

namespace App\Models;

use App\Models\Concerns\FiltreParAgence;
use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;

class Depense extends Model
{
    use HasUuid, FiltreParAgence;

    protected $fillable = [
        'uuid',
        'agence_id',
        'user_id',
        'date_depense',
        'montant',
        'libelle',
        'categorie',
    ];

    protected $casts = [
        'date_depense' => 'date',
        'montant' => 'integer',
    ];

    public function agence()
    {
        return $this->belongsTo(Agence::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}

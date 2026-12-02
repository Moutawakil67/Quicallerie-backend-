<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;

class Paiement extends Model
{
    use HasUuid;

    protected $fillable = [
        'uuid',
        'vente_id',
        'user_id',
        'montant',
        'mode',
        'reference',
        'date_paiement',
    ];

    protected $casts = [
        'montant' => 'integer',
        'date_paiement' => 'datetime',
    ];

    public function vente()
    {
        return $this->belongsTo(Vente::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}

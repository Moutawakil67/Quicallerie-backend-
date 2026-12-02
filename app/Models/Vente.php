<?php

namespace App\Models;

use App\Models\Concerns\FiltreParAgence;
use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;

class Vente extends Model
{
    use HasUuid, FiltreParAgence;

    protected $fillable = [
        'uuid',
        'numero',
        'agence_id',
        'user_id',
        'client_id',
        'remise_id',
        'devis_id',
        'reservation_id',
        'date_vente',
        'mode_paiement',
        'reference_mobile_money',
        'date_echeance',
        'montant_brut',
        'montant_remise',
        'montant_total',
        'statut',
        'motif_annulation',
        'annulee_par_user_id',
        'annulee_at',
    ];

    protected $casts = [
        'date_vente' => 'datetime',
        'date_echeance' => 'date',
        'annulee_at' => 'datetime',
        'montant_brut' => 'integer',
        'montant_remise' => 'integer',
        'montant_total' => 'integer',
    ];

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function annuleePar()
    {
        return $this->belongsTo(User::class, 'annulee_par_user_id');
    }

    public function agence()
    {
        return $this->belongsTo(Agence::class);
    }

    public function remise()
    {
        return $this->belongsTo(Remise::class);
    }

    public function devis()
    {
        return $this->belongsTo(Devis::class);
    }

    public function reservation()
    {
        return $this->belongsTo(Reservation::class);
    }

    public function lignes()
    {
        return $this->hasMany(LigneVente::class);
    }

    public function paiements()
    {
        return $this->hasMany(Paiement::class);
    }

    public function bonLivraison()
    {
        return $this->hasOne(BonLivraison::class);
    }

    public function solde(): int
    {
        if ($this->statut === 'ANNULEE') {
            return 0;
        }

        $paye = (int) $this->paiements()->sum('montant');

        return max(0, $this->montant_total - $paye);
    }
}

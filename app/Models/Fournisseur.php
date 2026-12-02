<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Fournisseur extends Model
{
    protected $fillable = ['nom', 'contact', 'actif'];

    protected $casts = ['actif' => 'boolean'];

    public function produits()
    {
        return $this->belongsToMany(Produit::class, 'fournisseur_produit')
            ->withPivot('prix_achat_reference');
    }

    public function commandes()
    {
        return $this->hasMany(Commande::class);
    }

    public function scopeActif($query)
    {
        return $query->where('actif', true);
    }
}

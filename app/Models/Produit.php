<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Produit extends Model
{
    protected $fillable = [
        'categorie_id',
        'nom',
        'description',
        'prix_detail',
        'prix_gros',
        'stock_minimum',
        'actif',
    ];

    protected $casts = [
        'prix_detail' => 'integer',
        'prix_gros' => 'integer',
        'stock_minimum' => 'integer',
        'actif' => 'boolean',
    ];

    public function categorie()
    {
        return $this->belongsTo(Category::class, 'categorie_id');
    }

    public function stocks()
    {
        return $this->hasMany(Stock::class);
    }

    public function fournisseurs()
    {
        return $this->belongsToMany(Fournisseur::class, 'fournisseur_produit')
            ->withPivot('prix_achat_reference');
    }

    public function scopeActif($query)
    {
        return $query->where('actif', true);
    }
}

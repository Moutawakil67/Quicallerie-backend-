<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JournalAction extends Model
{
    protected $fillable = [
        'user_id',
        'agence_id',
        'action',
        'entite',
        'entite_id',
        'details',
        'adresse_ip',
    ];

    public $timestamps = false;

    protected $casts = [
        'details' => 'array',
    ];

    protected $hidden = ['user_id', 'agence_id', 'entite_id'];

    public function user(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function agence(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Agence::class);
    }

    public function scopeParEntite($query, string $entite, int $entiteId)
    {
        return $query->where('entite', $entite)->where('entite_id', $entiteId);
    }

    public function scopeParAction($query, string $action)
    {
        return $query->where('action', $action);
    }
}
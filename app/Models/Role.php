<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    public const ADMIN        = 'ADMIN';
    public const RESPONSABLE  = 'RESPONSABLE';
    public const CAISSIER     = 'CAISSIER';
    public const MAGASINIER   = 'MAGASINIER';

    protected $fillable = ['code', 'libelle', 'description'];

    public static function codes(): array
    {
        return [self::ADMIN, self::RESPONSABLE, self::CAISSIER, self::MAGASINIER];
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'role_permission');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
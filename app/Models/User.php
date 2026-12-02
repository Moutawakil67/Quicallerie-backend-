<?php

namespace App\Models;

use App\Models\Concerns\FiltreParAgence;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasFactory, HasApiTokens, Notifiable, FiltreParAgence;

    protected static function booted(): void
    {
        static::creating(function ($user) {
            if (empty($user->uuid)) {
                $user->uuid = (string) \Illuminate\Support\Str::uuid();
            }
        });
    }

    protected $fillable = [
        'nom',
        'email',
        'password',
        'role_id',
        'agence_id',
        'actif',
        'derniere_connexion',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password'           => 'hashed',
            'actif'              => 'boolean',
            'derniere_connexion' => 'datetime',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function agence(): BelongsTo
    {
        return $this->belongsTo(Agence::class);
    }

    public function isActif(): bool
    {
        return $this->actif === true;
    }

    public function estAdmin(): bool
    {
        $role = Role::find($this->role_id);

        return $role?->code === Role::ADMIN;
    }

    public function isAdmin(): bool
    {
        return $this->estAdmin();
    }

    public function estResponsable(): bool
    {
        $this->loadMissing('role');

        return $this->role?->code === Role::RESPONSABLE;
    }

    public function hasPermission(string $code): bool
    {
        return in_array($code, $this->permissionCodes(), true);
    }

    public function permissionCodes(): array
    {
        $this->loadMissing('role.permissions');

        return $this->role?->permissions->pluck('code')->values()->all() ?? [];
    }

    public function scopeActif(Builder $query): Builder
    {
        return $query->where('actif', true);
    }

    public function scopeParAgence(Builder $query): Builder
    {
        return $query->where('agence_id', auth()?->user()?->agence_id);
    }
}
<?php

namespace App\Models;

use App\Models\Concerns\FiltreParAgence;
use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;

class ClotureCaisse extends Model
{
    use HasUuid, FiltreParAgence;

    protected $table = 'clotures_caisse';

    const CREATED_AT = 'created_at';
    const UPDATED_AT = null;

    protected $fillable = [
        'uuid',
        'agence_id',
        'user_id',
        'date_cloture',
        'total_especes',
        'total_mobile_money',
        'total_credit',
        'total_depenses',
        'benefice_net',
    ];

    protected $casts = [
        'date_cloture' => 'date',
        'total_especes' => 'integer',
        'total_mobile_money' => 'integer',
        'total_credit' => 'integer',
        'total_depenses' => 'integer',
        'benefice_net' => 'integer',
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

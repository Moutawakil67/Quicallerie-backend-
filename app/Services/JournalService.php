<?php

namespace App\Services;

use App\Models\JournalAction;
use Illuminate\Support\Facades\DB;

class JournalService
{
    public static function enregistrer(
        string $action,
        string $entite,
        int $entiteId,
        ?array $details = null,
        ?int $agenceId = null
    ): JournalAction {
        return DB::transaction(function () use ($action, $entite, $entiteId, $details, $agenceId) {
            $journalAction = JournalAction::create([
                'user_id' => auth()?->id(),
                'agence_id' => $agenceId ?? auth()?->user()?->agence_id,
                'action' => $action,
                'entite' => $entite,
                'entite_id' => $entiteId,
                'details' => $details,
                'adresse_ip' => request()?->ip(),
            ]);

            return $journalAction;
        });
    }
}
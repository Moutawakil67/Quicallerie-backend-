<?php

namespace App\Services;

use App\Exceptions\MetierException;
use App\Models\ClotureCaisse;
use App\Models\Depense;
use App\Models\User;
use App\Models\Vente;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ClotureService
{
    public function cloturer(array $data, User $user): ClotureCaisse
    {
        $uuid = $data['uuid'] ?? (string) Str::uuid();
        $existante = ClotureCaisse::where('uuid', $uuid)->with(['agence', 'user'])->first();
        if ($existante) {
            return $existante;
        }

        $agenceId = $user->isAdmin() ? (int) ($data['agence_id'] ?? 0) : (int) $user->agence_id;
        if ($agenceId <= 0) {
            throw new MetierException('Une agence est obligatoire pour clôturer la caisse.', 'AGENCE_REQUISE', 422);
        }

        $date = $data['date_cloture'] ?? now()->toDateString();

        return DB::transaction(function () use ($uuid, $agenceId, $date, $user) {
            $dejaCloture = ClotureCaisse::where('agence_id', $agenceId)
                ->whereDate('date_cloture', $date)
                ->exists();

            if ($dejaCloture) {
                throw new MetierException(
                    "Une clôture existe déjà pour cette agence à la date du {$date} (R15).",
                    'CLOTURE_EXISTANTE',
                    409
                );
            }

            $ventesJour = Vente::where('agence_id', $agenceId)
                ->where('statut', 'VALIDEE')
                ->whereDate('date_vente', $date);

            $totalEspeces = (int) (clone $ventesJour)->where('mode_paiement', 'ESPECES')->sum('montant_total');
            $totalMobileMoney = (int) (clone $ventesJour)->where('mode_paiement', 'MOBILE_MONEY')->sum('montant_total');
            $totalCredit = (int) (clone $ventesJour)->where('mode_paiement', 'CREDIT')->sum('montant_total');

            $totalDepenses = (int) Depense::where('agence_id', $agenceId)
                ->whereDate('date_depense', $date)
                ->sum('montant');

            $beneficeNet = ($totalEspeces + $totalMobileMoney + $totalCredit) - $totalDepenses;

            $cloture = ClotureCaisse::create([
                'uuid' => $uuid,
                'agence_id' => $agenceId,
                'user_id' => $user->id,
                'date_cloture' => $date,
                'total_especes' => $totalEspeces,
                'total_mobile_money' => $totalMobileMoney,
                'total_credit' => $totalCredit,
                'total_depenses' => $totalDepenses,
                'benefice_net' => $beneficeNet,
            ]);

            JournalService::enregistrer(
                'cloture.creer',
                'clotures_caisse',
                $cloture->id,
                ['date_cloture' => $date, 'benefice_net' => $beneficeNet],
                $agenceId
            );

            return $cloture->load(['agence', 'user']);
        });
    }
}

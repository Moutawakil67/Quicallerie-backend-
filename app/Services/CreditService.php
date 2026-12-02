<?php

namespace App\Services;

use App\Exceptions\MetierException;
use App\Models\Client;
use App\Models\Paiement;
use App\Models\User;
use App\Models\Vente;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreditService
{
    public function enregistrerPaiement(Vente $vente, array $data, User $user): Paiement
    {
        $uuid = $data['uuid'] ?? (string) Str::uuid();
        $existant = Paiement::where('uuid', $uuid)->first();
        if ($existant) {
            return $existant;
        }

        if (! $user->isAdmin() && $user->agence_id !== $vente->agence_id) {
            throw new MetierException('Accès refusé pour cette agence.', 'ACCES_REFUSE', 403);
        }

        return DB::transaction(function () use ($vente, $data, $user, $uuid) {
            $venteVerrouillee = Vente::where('id', $vente->id)->lockForUpdate()->firstOrFail();

            if ($venteVerrouillee->statut !== 'VALIDEE') {
                throw new MetierException('Impossible d\'encaisser sur une vente annulée.', 'VENTE_ANNULEE', 409);
            }

            if ($venteVerrouillee->mode_paiement !== 'CREDIT') {
                throw new MetierException('Cette vente n\'est pas une vente à crédit.', 'MODE_INVALIDE', 409);
            }

            $dejaPaye = (int) $venteVerrouillee->paiements()->sum('montant');
            $solde = max(0, $venteVerrouillee->montant_total - $dejaPaye);
            $montant = (int) $data['montant'];

            if ($montant > $solde) {
                throw new MetierException(
                    "Le paiement ({$montant}) dépasse le solde restant ({$solde}).",
                    'PAIEMENT_DEPASSE_SOLDE',
                    422,
                    ['montant' => ["Solde restant : {$solde}."]]
                );
            }

            return Paiement::create([
                'uuid' => $uuid,
                'vente_id' => $venteVerrouillee->id,
                'user_id' => $user->id,
                'montant' => $montant,
                'mode' => $data['mode'],
                'reference' => $data['reference'] ?? null,
                'date_paiement' => $data['date_paiement'] ?? now(),
            ]);
        });
    }

    public function dettesClient(Client $client, ?int $agenceId = null): array
    {
        $ventes = Vente::query()
            ->with(['paiements', 'agence:id,nom'])
            ->where('client_id', $client->id)
            ->where('statut', 'VALIDEE')
            ->where('mode_paiement', 'CREDIT')
            ->when($agenceId, fn ($q) => $q->where('agence_id', $agenceId))
            ->orderByDesc('date_vente')
            ->get();

        $totalDettes = 0;
        $totalPaye = 0;

        $details = $ventes->map(function (Vente $v) use (&$totalDettes, &$totalPaye) {
            $paye = (int) $v->paiements->sum('montant');
            $solde = max(0, $v->montant_total - $paye);
            $totalDettes += $v->montant_total;
            $totalPaye += $paye;

            return [
                'vente_id' => $v->id,
                'numero' => $v->numero,
                'agence' => $v->agence?->nom,
                'date_vente' => $v->date_vente?->toISOString(),
                'date_echeance' => $v->date_echeance?->toDateString(),
                'montant_total' => $v->montant_total,
                'total_paye' => $paye,
                'solde_restant' => $solde,
            ];
        })->all();

        return [
            'client_id' => $client->id,
            'nom' => $client->nom,
            'total_dettes' => $totalDettes,
            'total_paye' => $totalPaye,
            'reste_du' => max(0, $totalDettes - $totalPaye),
            'ventes_credit' => $details,
        ];
    }
}

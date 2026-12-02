<?php

namespace App\Services;

use App\Models\Client;
use App\Models\Vente;

class ScoreFideliteService
{
    public function classement(?int $agenceId = null, int $limit = 10): array
    {
        $debut = now()->subMonths(12);

        $ventes = Vente::query()
            ->with('paiements')
            ->where('statut', 'VALIDEE')
            ->whereNotNull('client_id')
            ->where('date_vente', '>=', $debut)
            ->when($agenceId, fn ($q) => $q->where('agence_id', $agenceId))
            ->get();

        if ($ventes->isEmpty()) {
            return [];
        }

        $parClient = $ventes->groupBy('client_id');

        $montantMax = $parClient->map(fn ($list) => $list->sum('montant_total'))->max() ?: 1;
        $freqMax = $parClient->map(fn ($list) => $list->count())->max() ?: 1;

        $clients = Client::whereIn('id', $parClient->keys())->get()->keyBy('id');

        $resultats = [];
        foreach ($parClient as $clientId => $clientVentes) {
            $client = $clients->get($clientId);
            if (! $client) {
                continue;
            }

            $montantTotal = (int) $clientVentes->sum('montant_total');
            $frequence = $clientVentes->count();

            $a = ($montantTotal / $montantMax) * 100;
            $b = ($frequence / $freqMax) * 100;
            $c = $this->calculerFiabilite($clientVentes);

            $score = round(0.40 * $a + 0.30 * $b + 0.30 * $c, 2);

            $resultats[] = [
                'client_id' => $client->id,
                'nom' => $client->nom,
                'telephone' => $client->telephone,
                'type' => $client->type,
                'montant_total' => $montantTotal,
                'frequence' => $frequence,
                'composante_a' => round($a, 2),
                'composante_b' => round($b, 2),
                'composante_c' => round($c, 2),
                'score' => $score,
            ];
        }

        usort($resultats, function (array $x, array $y) {
            if ($y['score'] !== $x['score']) {
                return $y['score'] <=> $x['score'];
            }

            return $y['montant_total'] <=> $x['montant_total'];
        });

        return array_slice($resultats, 0, $limit);
    }

    public function scoreClient(Client $client, ?int $agenceId = null): float
    {
        $classement = $this->classement($agenceId, 10000);
        foreach ($classement as $ligne) {
            if ($ligne['client_id'] === $client->id) {
                return $ligne['score'];
            }
        }

        return 0.0;
    }

    private function calculerFiabilite($clientVentes): float
    {
        $credits = $clientVentes->where('mode_paiement', 'CREDIT');
        if ($credits->isEmpty()) {
            return 50.0;
        }

        $soldeesATemps = 0;
        foreach ($credits as $vente) {
            $paye = (int) $vente->paiements->sum('montant');
            if ($paye < $vente->montant_total) {
                continue;
            }

            if ($vente->date_echeance === null) {
                $soldeesATemps++;
                continue;
            }

            $dernierPaiement = $vente->paiements->max('date_paiement');
            if ($dernierPaiement && $dernierPaiement->lte($vente->date_echeance->copy()->endOfDay())) {
                $soldeesATemps++;
            }
        }

        return ($soldeesATemps / $credits->count()) * 100;
    }
}

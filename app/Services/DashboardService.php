<?php

namespace App\Services;

use App\Models\Commande;
use App\Models\Depense;
use App\Models\LigneVente;
use App\Models\Paiement;
use App\Models\Stock;
use App\Models\TransfertStock;
use App\Models\User;
use App\Models\Vente;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    public function __construct(private readonly ScoreFideliteService $scoreService)
    {
    }

    public function direction(?int $agenceId = null): array
    {
        $ca = $this->calculerCa($agenceId);
        $depenses = $this->calculerDepensesMois($agenceId);
        $beneficeMois = $ca['mois'] - $depenses;

        return [
            'chiffre_affaires' => $ca,
            'depenses_mois' => $depenses,
            'benefice_mois' => $beneficeMois,
            'produits_plus_vendus' => $this->produitsPlusVendus($agenceId),
            'stocks_bas' => $this->stocksBas($agenceId),
            'ruptures' => $this->ruptures($agenceId),
            'dettes_en_attente' => $this->dettesEnAttente($agenceId),
            'commandes_en_cours' => $this->commandesEnCours($agenceId),
            'transferts_en_attente' => $this->transfertsEnAttente($agenceId),
            'top_clients' => $this->scoreService->classement($agenceId, 10),
            'comparaison_agences' => $this->comparaisonAgences(),
            'suggestions_transfert' => $this->suggestionsTransfert(),
        ];
    }

    public function agence(User $user, ?int $agenceIdParam = null): array
    {
        $agenceId = $user->isAdmin() ? ($agenceIdParam ?? $user->agence_id) : $user->agence_id;
        $role = $user->role?->code;

        $data = [
            'agence_id' => $agenceId,
            'stocks_bas' => $this->stocksBas($agenceId),
            'ruptures' => $this->ruptures($agenceId),
        ];

        if ($role === 'MAGASINIER') {
            $data['commandes_en_cours'] = $this->commandesEnCours($agenceId);
            $data['transferts_en_attente'] = $this->transfertsEnAttente($agenceId);

            return $data;
        }

        $ca = $this->calculerCa($agenceId);
        $data['chiffre_affaires'] = $ca;
        $data['produits_plus_vendus'] = $this->produitsPlusVendus($agenceId);
        $data['dettes_en_attente'] = $this->dettesEnAttente($agenceId);

        if (in_array($role, ['ADMIN', 'RESPONSABLE'], true)) {
            $depenses = $this->calculerDepensesMois($agenceId);
            $data['depenses_mois'] = $depenses;
            $data['benefice_mois'] = $ca['mois'] - $depenses;
            $data['top_clients'] = $this->scoreService->classement($agenceId, 10);
            $data['commandes_en_cours'] = $this->commandesEnCours($agenceId);
            $data['transferts_en_attente'] = $this->transfertsEnAttente($agenceId);
        }

        return $data;
    }

    private function calculerCa(?int $agenceId): array
    {
        $base = Vente::query()
            ->where('statut', 'VALIDEE')
            ->when($agenceId, fn ($q) => $q->where('agence_id', $agenceId));

        $today = now()->toDateString();
        $weekStart = now()->startOfWeek()->toDateTimeString();
        $monthStart = now()->startOfMonth()->toDateTimeString();

        return [
            'jour' => (int) (clone $base)->whereDate('date_vente', $today)->sum('montant_total'),
            'semaine' => (int) (clone $base)->where('date_vente', '>=', $weekStart)->sum('montant_total'),
            'mois' => (int) (clone $base)->where('date_vente', '>=', $monthStart)->sum('montant_total'),
        ];
    }

    private function calculerDepensesMois(?int $agenceId): int
    {
        return (int) Depense::query()
            ->when($agenceId, fn ($q) => $q->where('agence_id', $agenceId))
            ->where('date_depense', '>=', now()->startOfMonth()->toDateString())
            ->sum('montant');
    }

    private function produitsPlusVendus(?int $agenceId, int $limit = 10): array
    {
        return LigneVente::query()
            ->select('produit_id', DB::raw('SUM(quantite) as total_quantite'), DB::raw('SUM(montant_ligne) as total_montant'))
            ->whereHas('vente', function ($q) use ($agenceId) {
                $q->where('statut', 'VALIDEE')
                    ->when($agenceId, fn ($sub) => $sub->where('agence_id', $agenceId));
            })
            ->with('produit:id,nom')
            ->groupBy('produit_id')
            ->orderByDesc('total_quantite')
            ->limit($limit)
            ->get()
            ->map(fn ($row) => [
                'produit_id' => $row->produit_id,
                'nom' => $row->produit?->nom,
                'quantite_vendue' => (int) $row->total_quantite,
                'montant_total' => (int) $row->total_montant,
            ])
            ->all();
    }

    private function stocksBas(?int $agenceId): array
    {
        return Stock::query()
            ->with(['produit:id,nom,stock_minimum', 'agence:id,nom'])
            ->when($agenceId, fn ($q) => $q->where('agence_id', $agenceId))
            ->whereHas('produit', function ($q) {
                $q->where('actif', true)
                    ->whereColumn('stocks.quantite', '<', 'produits.stock_minimum');
            })
            ->get()
            ->map(fn (Stock $s) => [
                'produit_id' => $s->produit_id,
                'produit' => $s->produit?->nom,
                'agence_id' => $s->agence_id,
                'agence' => $s->agence?->nom,
                'quantite' => $s->quantite,
                'stock_minimum' => $s->produit?->stock_minimum ?? 0,
            ])
            ->all();
    }

    private function ruptures(?int $agenceId): array
    {
        $ruptures = Stock::query()
            ->with(['produit:id,nom', 'agence:id,nom'])
            ->when($agenceId, fn ($q) => $q->where('agence_id', $agenceId))
            ->where('quantite', 0)
            ->get();

        return $ruptures->map(function (Stock $s) {
            $autresAgences = Stock::where('produit_id', $s->produit_id)
                ->where('agence_id', '!=', $s->agence_id)
                ->whereRaw('quantite > quantite_reservee')
                ->with('agence:id,nom')
                ->get()
                ->map(fn ($other) => [
                    'agence_id' => $other->agence_id,
                    'agence' => $other->agence?->nom,
                    'disponible' => $other->disponible(),
                ])
                ->all();

            return [
                'produit_id' => $s->produit_id,
                'produit' => $s->produit?->nom,
                'agence_id' => $s->agence_id,
                'agence' => $s->agence?->nom,
                'disponible_ailleurs' => $autresAgences,
            ];
        })->all();
    }

    private function dettesEnAttente(?int $agenceId): int
    {
        $ventesCredit = Vente::query()
            ->where('statut', 'VALIDEE')
            ->where('mode_paiement', 'CREDIT')
            ->when($agenceId, fn ($q) => $q->where('agence_id', $agenceId));

        $totalCredit = (int) (clone $ventesCredit)->sum('montant_total');
        $totalPaye = (int) Paiement::whereIn('vente_id', (clone $ventesCredit)->select('id'))->sum('montant');

        return max(0, $totalCredit - $totalPaye);
    }

    private function commandesEnCours(?int $agenceId): int
    {
        return Commande::query()
            ->whereIn('statut', ['EN_ATTENTE', 'PARTIELLEMENT_LIVREE'])
            ->when($agenceId, fn ($q) => $q->where('agence_id', $agenceId))
            ->count();
    }

    private function transfertsEnAttente(?int $agenceId): int
    {
        return TransfertStock::query()
            ->where('statut', 'EN_ATTENTE')
            ->when($agenceId, fn ($q) => $q->where('agence_destination_id', $agenceId))
            ->count();
    }

    private function comparaisonAgences(): array
    {
        return Vente::query()
            ->select('agence_id', DB::raw('COUNT(*) as nb_ventes'), DB::raw('SUM(montant_total) as chiffre_affaires'))
            ->where('statut', 'VALIDEE')
            ->with('agence:id,nom')
            ->groupBy('agence_id')
            ->orderByDesc('chiffre_affaires')
            ->get()
            ->map(fn ($row) => [
                'agence_id' => $row->agence_id,
                'agence' => $row->agence?->nom,
                'nb_ventes' => (int) $row->nb_ventes,
                'chiffre_affaires' => (int) $row->chiffre_affaires,
            ])
            ->all();
    }

    private function suggestionsTransfert(): array
    {
        $ruptures = $this->ruptures(null);
        $suggestions = [];

        foreach ($ruptures as $rupture) {
            if (! empty($rupture['disponible_ailleurs'])) {
                $source = $rupture['disponible_ailleurs'][0];
                $suggestions[] = [
                    'produit_id' => $rupture['produit_id'],
                    'produit' => $rupture['produit'],
                    'agence_destination' => $rupture['agence'],
                    'agence_source_suggeree' => $source['agence'],
                    'quantite_disponible_source' => $source['disponible'],
                    'message' => "Le produit {$rupture['produit']} est en rupture à {$rupture['agence']} mais disponible à {$source['agence']} ({$source['disponible']}).",
                ];
            }
        }

        return $suggestions;
    }
}

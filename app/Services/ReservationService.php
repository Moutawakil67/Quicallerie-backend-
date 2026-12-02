<?php

namespace App\Services;

use App\Exceptions\MetierException;
use App\Models\Parametre;
use App\Models\Reservation;
use App\Models\User;
use App\Models\Vente;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ReservationService
{
    public function __construct(
        private readonly StockService $stockService,
        private readonly VenteService $venteService
    ) {
    }

    public function creer(array $data, User $user): Reservation
    {
        $uuid = $data['uuid'] ?? (string) Str::uuid();
        $existante = Reservation::where('uuid', $uuid)->with(['lignes.produit', 'client', 'agence'])->first();
        if ($existante) {
            return $existante;
        }

        $agenceId = $user->isAdmin() ? (int) ($data['agence_id'] ?? 0) : (int) $user->agence_id;
        if ($agenceId <= 0) {
            throw new MetierException('Une agence est requise.', 'AGENCE_REQUISE', 422);
        }

        $dureeJours = max(1, Parametre::getInt('reservation.duree_jours', 7));

        return DB::transaction(function () use ($data, $user, $uuid, $agenceId, $dureeJours) {
            $now = now();

            $reservation = Reservation::create([
                'uuid' => $uuid,
                'numero' => NumeroService::generer('R', 'reservations', $agenceId),
                'agence_id' => $agenceId,
                'client_id' => $data['client_id'],
                'user_id' => $user->id,
                'date_reservation' => $now,
                'date_expiration' => $now->copy()->addDays($dureeJours),
                'statut' => 'ACTIVE',
            ]);

            $lignesTriees = collect($data['lignes'])->sortBy('produit_id')->values();
            foreach ($lignesTriees as $index => $ligne) {
                $this->stockService->reserver(
                    (int) $ligne['produit_id'],
                    $agenceId,
                    (int) $ligne['quantite'],
                    "lignes.{$index}.quantite"
                );

                $reservation->lignes()->create([
                    'produit_id' => $ligne['produit_id'],
                    'quantite' => (int) $ligne['quantite'],
                ]);
            }

            return $reservation->load(['lignes.produit', 'client', 'agence']);
        });
    }

    public function liberer(Reservation $reservation, ?User $user = null, string $nouveauStatut = 'ANNULEE'): Reservation
    {
        if ($user && ! $user->isAdmin() && $user->agence_id !== $reservation->agence_id) {
            throw new MetierException('Accès refusé.', 'ACCES_REFUSE', 403);
        }

        return DB::transaction(function () use ($reservation, $user, $nouveauStatut) {
            $res = Reservation::where('id', $reservation->id)->with('lignes')->lockForUpdate()->firstOrFail();

            if ($res->statut !== 'ACTIVE') {
                throw new MetierException('Seule une réservation active peut être libérée.', 'TRANSITION_INVALIDE', 409);
            }

            foreach ($res->lignes->sortBy('produit_id') as $ligne) {
                $this->stockService->libererReservation($ligne->produit_id, $res->agence_id, $ligne->quantite);
            }

            $res->update([
                'statut' => $nouveauStatut,
                'liberee_par_user_id' => $user?->id,
                'liberee_at' => now(),
            ]);

            if ($user) {
                JournalService::enregistrer(
                    'reservation.liberer',
                    'reservations',
                    $res->id,
                    ['numero' => $res->numero, 'statut' => $nouveauStatut],
                    $res->agence_id
                );
            }

            return $res->fresh(['lignes.produit', 'client', 'agence']);
        });
    }

    public function honorer(Reservation $reservation, array $data, User $user): Vente
    {
        if (! $user->isAdmin() && $user->agence_id !== $reservation->agence_id) {
            throw new MetierException('Accès refusé.', 'ACCES_REFUSE', 403);
        }

        $reservation->load('lignes');

        return $this->venteService->creer([
            'uuid' => $data['uuid'] ?? null,
            'agence_id' => $reservation->agence_id,
            'client_id' => $reservation->client_id,
            'remise_id' => $data['remise_id'] ?? null,
            'reservation_id' => $reservation->id,
            'mode_paiement' => $data['mode_paiement'] ?? 'ESPECES',
            'reference_mobile_money' => $data['reference_mobile_money'] ?? null,
            'date_echeance' => $data['date_echeance'] ?? null,
            'lignes' => $reservation->lignes->map(fn ($l) => [
                'produit_id' => $l->produit_id,
                'quantite' => $l->quantite,
                'type_prix' => 'DETAIL',
            ])->all(),
        ], $user);
    }

    public function expirerReservations(): int
    {
        $expirees = Reservation::where('statut', 'ACTIVE')
            ->where('date_expiration', '<=', now())
            ->get();

        $count = 0;
        foreach ($expirees as $reservation) {
            try {
                $this->liberer($reservation, null, 'EXPIREE');
                $count++;
            } catch (MetierException) {
                // Déjà traitée concurremment
            }
        }

        return $count;
    }
}

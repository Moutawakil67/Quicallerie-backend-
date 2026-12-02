<?php

namespace App\Services;

use App\Exceptions\MetierException;
use App\Models\Parametre;
use App\Models\Remise;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RemiseService
{
    public function demander(array $data, User $demandeur): Remise
    {
        $agenceId = $demandeur->isAdmin()
            ? (int) ($data['agence_id'] ?? 0)
            : (int) $demandeur->agence_id;

        if ($agenceId <= 0) {
            throw new MetierException('Une agence est requise pour demander une remise.', 'AGENCE_REQUISE', 422);
        }

        return DB::transaction(function () use ($data, $demandeur, $agenceId) {
            $remise = Remise::create([
                'agence_id' => $agenceId,
                'demandeur_user_id' => $demandeur->id,
                'montant' => (int) $data['montant'],
                'pourcentage' => (float) $data['pourcentage'],
                'motif' => $data['motif'] ?? null,
                'statut' => 'EN_ATTENTE',
            ]);

            JournalService::enregistrer(
                'remise.demander',
                'remises',
                $remise->id,
                ['montant' => $remise->montant, 'pourcentage' => $remise->pourcentage],
                $agenceId
            );

            return $remise->load(['agence', 'demandeur']);
        });
    }

    public function approuver(Remise $remise, User $approbateur): Remise
    {
        $this->verifierDroitDecision($remise, $approbateur);

        if ($remise->statut !== 'EN_ATTENTE') {
            throw new MetierException('Cette remise a déjà été traitée.', 'TRANSITION_INVALIDE', 409);
        }

        $roleCode = $approbateur->role?->code ?? 'CAISSIER';
        $plafond = Parametre::getFloat("remise.plafond.{$roleCode}", 0);

        if ($remise->pourcentage > $plafond) {
            throw new MetierException(
                "La remise ({$remise->pourcentage}%) dépasse le plafond autorisé ({$plafond}%).",
                'PLAFOND_REMISE_DEPASSE',
                422,
                ['pourcentage' => ["Plafond autorisé : {$plafond}%."]]
            );
        }

        return DB::transaction(function () use ($remise, $approbateur) {
            $remise->update([
                'approbateur_user_id' => $approbateur->id,
                'statut' => 'APPROUVEE',
                'decided_at' => now(),
            ]);

            JournalService::enregistrer(
                'remise.approuver',
                'remises',
                $remise->id,
                ['montant' => $remise->montant, 'pourcentage' => $remise->pourcentage],
                $remise->agence_id
            );

            return $remise->fresh(['agence', 'demandeur', 'approbateur']);
        });
    }

    public function refuser(Remise $remise, ?string $motif, User $approbateur): Remise
    {
        $this->verifierDroitDecision($remise, $approbateur);

        if ($remise->statut !== 'EN_ATTENTE') {
            throw new MetierException('Cette remise a déjà été traitée.', 'TRANSITION_INVALIDE', 409);
        }

        return DB::transaction(function () use ($remise, $motif, $approbateur) {
            $remise->update([
                'approbateur_user_id' => $approbateur->id,
                'statut' => 'REFUSEE',
                'motif' => $motif ?? $remise->motif,
                'decided_at' => now(),
            ]);

            JournalService::enregistrer(
                'remise.refuser',
                'remises',
                $remise->id,
                ['motif' => $motif],
                $remise->agence_id
            );

            return $remise->fresh(['agence', 'demandeur', 'approbateur']);
        });
    }

    private function verifierDroitDecision(Remise $remise, User $approbateur): void
    {
        if ($approbateur->isAdmin()) {
            return;
        }

        if (! $approbateur->estResponsable() || $approbateur->agence_id !== $remise->agence_id) {
            throw new MetierException('Vous ne pouvez pas décider d\'une remise d\'une autre agence.', 'ACCES_REFUSE', 403);
        }
    }
}

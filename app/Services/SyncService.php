<?php

namespace App\Services;

use App\Exceptions\MetierException;
use App\Models\Client;
use App\Models\Depense;
use App\Models\MouvementStock;
use App\Models\Paiement;
use App\Models\Retour;
use App\Models\User;
use App\Models\Vente;
use Illuminate\Validation\ValidationException;
use Throwable;

class SyncService
{
    public function __construct(
        private readonly VenteService $venteService,
        private readonly CreditService $creditService,
        private readonly RetourService $retourService,
        private readonly StockService $stockService,
    ) {
    }

    public function synchroniser(array $operations, User $user): array
    {
        $resultats = [];

        foreach ($operations as $op) {
            $uuid = $op['uuid'];
            $type = $op['type'];
            $payload = $op['payload'];
            $payload['uuid'] = $uuid;

            try {
                $resultats[] = $this->executerOperation($type, $uuid, $payload, $user);
            } catch (MetierException $e) {
                $resultats[] = [
                    'uuid' => $uuid,
                    'type' => $type,
                    'statut' => 'erreur',
                    'code' => $e->errorCode,
                    'message' => $e->getMessage(),
                ];
            } catch (ValidationException $e) {
                $resultats[] = [
                    'uuid' => $uuid,
                    'type' => $type,
                    'statut' => 'erreur',
                    'code' => 'VALIDATION_ECHOUEE',
                    'message' => $e->getMessage(),
                ];
            } catch (Throwable $e) {
                $resultats[] = [
                    'uuid' => $uuid,
                    'type' => $type,
                    'statut' => 'erreur',
                    'code' => 'ERREUR_INTERNE',
                    'message' => $e->getMessage(),
                ];
            }
        }

        return $resultats;
    }

    private function executerOperation(string $type, string $uuid, array $payload, User $user): array
    {
        return match ($type) {
            'client' => $this->syncClient($uuid, $payload),
            'vente' => $this->syncVente($uuid, $payload, $user),
            'paiement' => $this->syncPaiement($uuid, $payload, $user),
            'depense' => $this->syncDepense($uuid, $payload, $user),
            'retour' => $this->syncRetour($uuid, $payload, $user),
            'mouvement' => $this->syncMouvement($uuid, $payload, $user),
            default => throw new MetierException("Type d'opération inconnu : {$type}.", 'TYPE_INCONNU', 422),
        };
    }

    private function syncClient(string $uuid, array $payload): array
    {
        if ($existant = Client::where('uuid', $uuid)->first()) {
            return ['uuid' => $uuid, 'type' => 'client', 'statut' => 'deja_existant', 'id' => $existant->id];
        }

        $client = Client::create([
            'uuid' => $uuid,
            'nom' => $payload['nom'],
            'telephone' => $payload['telephone'] ?? null,
            'adresse' => $payload['adresse'] ?? null,
            'type' => $payload['type'] ?? 'PARTICULIER',
            'actif' => true,
        ]);

        return ['uuid' => $uuid, 'type' => 'client', 'statut' => 'succes', 'id' => $client->id];
    }

    private function syncVente(string $uuid, array $payload, User $user): array
    {
        if ($existant = Vente::where('uuid', $uuid)->first()) {
            return ['uuid' => $uuid, 'type' => 'vente', 'statut' => 'deja_existant', 'id' => $existant->id];
        }

        $vente = $this->venteService->creer($payload, $user);

        return ['uuid' => $uuid, 'type' => 'vente', 'statut' => 'succes', 'id' => $vente->id];
    }

    private function syncPaiement(string $uuid, array $payload, User $user): array
    {
        if ($existant = Paiement::where('uuid', $uuid)->first()) {
            return ['uuid' => $uuid, 'type' => 'paiement', 'statut' => 'deja_existant', 'id' => $existant->id];
        }

        $vente = Vente::findOrFail($payload['vente_id']);
        $paiement = $this->creditService->enregistrerPaiement($vente, $payload, $user);

        return ['uuid' => $uuid, 'type' => 'paiement', 'statut' => 'succes', 'id' => $paiement->id];
    }

    private function syncDepense(string $uuid, array $payload, User $user): array
    {
        if ($existant = Depense::where('uuid', $uuid)->first()) {
            return ['uuid' => $uuid, 'type' => 'depense', 'statut' => 'deja_existant', 'id' => $existant->id];
        }

        $agenceId = $user->isAdmin() ? (int) ($payload['agence_id'] ?? 0) : (int) $user->agence_id;
        $depense = Depense::create([
            'uuid' => $uuid,
            'agence_id' => $agenceId,
            'user_id' => $user->id,
            'date_depense' => $payload['date_depense'] ?? now()->toDateString(),
            'montant' => (int) $payload['montant'],
            'libelle' => $payload['libelle'],
            'categorie' => $payload['categorie'] ?? null,
        ]);

        return ['uuid' => $uuid, 'type' => 'depense', 'statut' => 'succes', 'id' => $depense->id];
    }

    private function syncRetour(string $uuid, array $payload, User $user): array
    {
        if ($existant = Retour::where('uuid', $uuid)->first()) {
            return ['uuid' => $uuid, 'type' => 'retour', 'statut' => 'deja_existant', 'id' => $existant->id];
        }

        $retour = $this->retourService->enregistrerRetour($payload, $user);

        return ['uuid' => $uuid, 'type' => 'retour', 'statut' => 'succes', 'id' => $retour->id];
    }

    private function syncMouvement(string $uuid, array $payload, User $user): array
    {
        if ($existant = MouvementStock::where('uuid', $uuid)->first()) {
            return ['uuid' => $uuid, 'type' => 'mouvement', 'statut' => 'deja_existant', 'id' => $existant->id];
        }

        $agenceId = $user->isAdmin() ? (int) ($payload['agence_id'] ?? 0) : (int) $user->agence_id;
        $meta = ['uuid' => $uuid, 'motif' => $payload['motif'] ?? null];

        $mvt = $payload['type'] === 'ENTREE'
            ? $this->stockService->entree($payload['produit_id'], $agenceId, (int) $payload['quantite'], 'MANUEL', $user->id, $meta)
            : $this->stockService->sortie($payload['produit_id'], $agenceId, (int) $payload['quantite'], 'MANUEL', $user->id, $meta);

        return ['uuid' => $uuid, 'type' => 'mouvement', 'statut' => 'succes', 'id' => $mvt->id];
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\MetierException;
use App\Http\Controllers\Controller;
use App\Models\Commande;
use App\Services\NumeroService;
use App\Services\ReceptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CommandeController extends Controller
{
    public function __construct(private readonly ReceptionService $receptionService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $perPage = min((int) $request->input('per_page', 20), 100);
        $user = $request->user();

        $commandes = Commande::query()
            ->with(['fournisseur:id,nom', 'agence:id,nom', 'lignes.produit:id,nom'])
            ->dansPerimetre($user)
            ->when($request->filled('statut'), fn ($q) => $q->where('statut', $request->input('statut')))
            ->when($request->filled('fournisseur_id'), fn ($q) => $q->where('fournisseur_id', $request->integer('fournisseur_id')))
            ->orderByDesc('date_commande')
            ->orderByDesc('id')
            ->paginate($perPage);

        return response()->json($commandes);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'fournisseur_id' => ['required', 'integer', 'exists:fournisseurs,id'],
            'agence_id' => ['nullable', 'integer', 'exists:agences,id'],
            'date_commande' => ['nullable', 'date'],
            'lignes' => ['required', 'array', 'min:1'],
            'lignes.*.produit_id' => ['required', 'integer', 'exists:produits,id'],
            'lignes.*.quantite_commandee' => ['required', 'integer', 'min:1'],
            'lignes.*.prix_unitaire' => ['required', 'integer', 'min:0'],
        ]);

        $user = $request->user();
        $agenceId = $user->isAdmin() ? (int) ($validated['agence_id'] ?? 0) : (int) $user->agence_id;
        if ($agenceId <= 0) {
            throw new MetierException('Une agence est requise.', 'AGENCE_REQUISE', 422);
        }

        $commande = DB::transaction(function () use ($validated, $user, $agenceId) {
            $commande = Commande::create([
                'numero' => NumeroService::generer('C', 'commandes', $agenceId),
                'fournisseur_id' => $validated['fournisseur_id'],
                'agence_id' => $agenceId,
                'user_id' => $user->id,
                'date_commande' => $validated['date_commande'] ?? now()->toDateString(),
                'statut' => 'EN_ATTENTE',
            ]);

            foreach ($validated['lignes'] as $ligne) {
                $commande->lignes()->create([
                    'produit_id' => $ligne['produit_id'],
                    'quantite_commandee' => $ligne['quantite_commandee'],
                    'quantite_recue' => 0,
                    'prix_unitaire' => $ligne['prix_unitaire'],
                ]);
            }

            return $commande->load(['fournisseur', 'agence', 'lignes.produit']);
        });

        return response()->json(['data' => $commande], 201);
    }

    public function show(Request $request, Commande $commande): JsonResponse
    {
        if (! $request->user()->isAdmin() && $request->user()->agence_id !== $commande->agence_id) {
            return response()->json(['message' => 'Accès refusé.'], 403);
        }

        return response()->json(['data' => $commande->load(['fournisseur', 'agence', 'lignes.produit'])]);
    }

    public function receptionner(Request $request, Commande $commande): JsonResponse
    {
        $validated = $request->validate([
            'lignes' => ['required', 'array', 'min:1'],
            'lignes.*.ligne_commande_id' => ['required', 'integer'],
            'lignes.*.quantite_recue' => ['required', 'integer', 'min:1'],
        ]);

        $commande = $this->receptionService->receptionner($commande, $validated['lignes'], $request->user());

        return response()->json(['data' => $commande]);
    }
}

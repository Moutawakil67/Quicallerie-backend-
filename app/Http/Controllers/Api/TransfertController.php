<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TransfertStock;
use App\Services\TransfertService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TransfertController extends Controller
{
    public function __construct(private readonly TransfertService $transfertService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $perPage = min((int) $request->input('per_page', 20), 100);
        $user = $request->user();

        $transferts = TransfertStock::query()
            ->with(['produit:id,nom', 'agenceSource:id,nom', 'agenceDestination:id,nom'])
            ->dansPerimetre($user)
            ->when($request->filled('statut'), fn ($q) => $q->where('statut', $request->input('statut')))
            ->orderByDesc('date_envoi')
            ->paginate($perPage);

        return response()->json($transferts);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'produit_id' => ['required', 'integer', 'exists:produits,id'],
            'agence_source_id' => ['nullable', 'integer', 'exists:agences,id'],
            'agence_destination_id' => ['required', 'integer', 'exists:agences,id'],
            'quantite' => ['required', 'integer', 'min:1'],
        ]);

        $transfert = $this->transfertService->creer($validated, $request->user());

        return response()->json(['data' => $transfert], 201);
    }

    public function show(Request $request, TransfertStock $transfert): JsonResponse
    {
        $user = $request->user();
        if (! $user->isAdmin() && ! in_array($user->agence_id, [$transfert->agence_source_id, $transfert->agence_destination_id], true)) {
            return response()->json(['message' => 'Accès refusé.'], 403);
        }

        return response()->json(['data' => $transfert->load(['produit', 'agenceSource', 'agenceDestination', 'initiePar', 'validePar'])]);
    }

    public function valider(Request $request, TransfertStock $transfert): JsonResponse
    {
        $transfert = $this->transfertService->valider($transfert, $request->user());

        return response()->json(['data' => $transfert]);
    }

    public function annuler(Request $request, TransfertStock $transfert): JsonResponse
    {
        $transfert = $this->transfertService->annuler($transfert, $request->user());

        return response()->json(['data' => $transfert]);
    }
}

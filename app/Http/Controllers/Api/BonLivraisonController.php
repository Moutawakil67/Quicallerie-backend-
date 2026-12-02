<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BonLivraison;
use App\Services\LivraisonService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BonLivraisonController extends Controller
{
    public function __construct(private readonly LivraisonService $livraisonService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $perPage = min((int) $request->input('per_page', 20), 100);
        $user = $request->user();

        $bons = BonLivraison::query()
            ->with(['vente.client:id,nom', 'vente.agence:id,nom'])
            ->when(! $user->isAdmin(), fn ($q) => $q->whereHas('vente', fn ($v) => $v->where('agence_id', $user->agence_id)))
            ->when($request->filled('statut'), fn ($q) => $q->where('statut', $request->input('statut')))
            ->orderByDesc('created_at')
            ->paginate($perPage);

        return response()->json($bons);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'vente_id' => ['required', 'integer', 'exists:ventes,id'],
            'adresse_livraison' => ['required', 'string', 'max:255'],
            'nom_livreur' => ['nullable', 'string', 'max:120'],
            'chauffeur' => ['nullable', 'string', 'max:120'],
            'immatriculation' => ['nullable', 'string', 'max:30'],
            'frais_livraison' => ['nullable', 'integer', 'min:0'],
        ]);

        $bon = $this->livraisonService->creer($validated, $request->user());

        return response()->json(['data' => $bon], 201);
    }

    public function updateStatut(Request $request, BonLivraison $bonLivraison): JsonResponse
    {
        $validated = $request->validate([
            'statut' => ['required', 'in:PREPARE,EN_ROUTE,LIVRE'],
        ]);

        $bon = $this->livraisonService->changerStatut($bonLivraison, $validated['statut'], $request->user());

        return response()->json(['data' => $bon]);
    }
}

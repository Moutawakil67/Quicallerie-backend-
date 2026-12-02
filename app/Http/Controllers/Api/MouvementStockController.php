<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\MetierException;
use App\Http\Controllers\Controller;
use App\Models\MouvementStock;
use App\Services\StockService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MouvementStockController extends Controller
{
    public function __construct(private readonly StockService $stockService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $perPage = min((int) $request->input('per_page', 20), 100);
        $user = $request->user();

        $mouvements = MouvementStock::query()
            ->with(['produit:id,nom', 'agence:id,nom', 'user:id,nom'])
            ->dansPerimetre($user)
            ->when($request->filled('agence_id') && $user->isAdmin(), fn ($q) => $q->where('agence_id', $request->integer('agence_id')))
            ->when($request->filled('produit_id'), fn ($q) => $q->where('produit_id', $request->integer('produit_id')))
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->input('type')))
            ->when($request->filled('origine'), fn ($q) => $q->where('origine', $request->input('origine')))
            ->when($request->filled('date_debut'), fn ($q) => $q->whereDate('date_mouvement', '>=', $request->input('date_debut')))
            ->when($request->filled('date_fin'), fn ($q) => $q->whereDate('date_mouvement', '<=', $request->input('date_fin')))
            ->orderByDesc('date_mouvement')
            ->orderByDesc('id')
            ->paginate($perPage);

        return response()->json($mouvements);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'uuid' => ['nullable', 'uuid'],
            'produit_id' => ['required', 'integer', 'exists:produits,id'],
            'agence_id' => ['nullable', 'integer', 'exists:agences,id'],
            'type' => ['required', 'in:ENTREE,SORTIE'],
            'quantite' => ['required', 'integer', 'min:1'],
            'motif' => ['nullable', 'string', 'max:255'],
        ]);

        $user = $request->user();
        $agenceId = $user->isAdmin() ? (int) ($validated['agence_id'] ?? 0) : (int) $user->agence_id;
        if ($agenceId <= 0) {
            throw new MetierException('Une agence est obligatoire.', 'AGENCE_REQUISE', 422);
        }

        $meta = [
            'uuid' => $validated['uuid'] ?? null,
            'motif' => $validated['motif'] ?? null,
        ];

        $mouvement = $validated['type'] === 'ENTREE'
            ? $this->stockService->entree($validated['produit_id'], $agenceId, $validated['quantite'], 'MANUEL', $user->id, $meta)
            : $this->stockService->sortie($validated['produit_id'], $agenceId, $validated['quantite'], 'MANUEL', $user->id, $meta);

        return response()->json(['data' => $mouvement->load(['produit:id,nom', 'agence:id,nom'])], 201);
    }
}

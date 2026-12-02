<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Retour;
use App\Services\RetourService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RetourController extends Controller
{
    public function __construct(private readonly RetourService $retourService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $perPage = min((int) $request->input('per_page', 20), 100);
        $user = $request->user();

        $retours = Retour::query()
            ->with(['produit:id,nom', 'agence:id,nom'])
            ->dansPerimetre($user)
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->input('type')))
            ->orderByDesc('date_retour')
            ->paginate($perPage);

        return response()->json($retours);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'uuid' => ['nullable', 'uuid'],
            'type' => ['required', 'in:CLIENT,FOURNISSEUR'],
            'produit_id' => ['required', 'integer', 'exists:produits,id'],
            'agence_id' => ['nullable', 'integer', 'exists:agences,id'],
            'vente_id' => ['nullable', 'integer', 'exists:ventes,id'],
            'fournisseur_id' => ['nullable', 'integer', 'exists:fournisseurs,id'],
            'quantite' => ['required', 'integer', 'min:1'],
            'motif' => ['required', 'string', 'max:255'],
            'decision' => ['nullable', 'in:REMBOURSEMENT,ECHANGE'],
        ]);

        $retour = $this->retourService->enregistrerRetour($validated, $request->user());

        return response()->json(['data' => $retour], 201);
    }
}

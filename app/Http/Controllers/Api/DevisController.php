<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\VenteResource;
use App\Models\Devis;
use App\Services\DevisService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DevisController extends Controller
{
    public function __construct(private readonly DevisService $devisService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $perPage = min((int) $request->input('per_page', 20), 100);
        $user = $request->user();

        $devis = Devis::query()
            ->with(['client:id,nom', 'agence:id,nom', 'lignes.produit:id,nom'])
            ->dansPerimetre($user)
            ->when($request->filled('statut'), fn ($q) => $q->where('statut', $request->input('statut')))
            ->orderByDesc('date_devis')
            ->orderByDesc('id')
            ->paginate($perPage);

        return response()->json($devis);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'agence_id' => ['nullable', 'integer', 'exists:agences,id'],
            'client_id' => ['nullable', 'integer', 'exists:clients,id'],
            'date_devis' => ['nullable', 'date'],
            'date_validite' => ['required', 'date', 'after_or_equal:today'],
            'statut' => ['nullable', 'in:BROUILLON,VALIDE'],
            'lignes' => ['required', 'array', 'min:1'],
            'lignes.*.produit_id' => ['required', 'integer', 'exists:produits,id'],
            'lignes.*.quantite' => ['required', 'integer', 'min:1'],
            'lignes.*.type_prix' => ['nullable', 'in:DETAIL,GROS'],
        ]);

        $devis = $this->devisService->creer($validated, $request->user());

        return response()->json(['data' => $devis], 201);
    }

    public function show(Request $request, Devis $devi): JsonResponse
    {
        if (! $request->user()->isAdmin() && $request->user()->agence_id !== $devi->agence_id) {
            return response()->json(['message' => 'Accès refusé.'], 403);
        }

        return response()->json(['data' => $devi->load(['lignes.produit', 'client', 'agence'])]);
    }

    public function update(Request $request, Devis $devi): JsonResponse
    {
        $validated = $request->validate([
            'client_id' => ['nullable', 'integer', 'exists:clients,id'],
            'date_validite' => ['sometimes', 'date'],
            'lignes' => ['sometimes', 'array', 'min:1'],
            'lignes.*.produit_id' => ['required_with:lignes', 'integer', 'exists:produits,id'],
            'lignes.*.quantite' => ['required_with:lignes', 'integer', 'min:1'],
            'lignes.*.type_prix' => ['nullable', 'in:DETAIL,GROS'],
        ]);

        $devis = $this->devisService->modifier($devi, $validated, $request->user());

        return response()->json(['data' => $devis]);
    }

    public function valider(Request $request, Devis $devi): JsonResponse
    {
        $devis = $this->devisService->valider($devi, $request->user());

        return response()->json(['data' => $devis]);
    }

    public function convertir(Request $request, Devis $devi): JsonResponse
    {
        $validated = $request->validate([
            'uuid' => ['nullable', 'uuid'],
            'client_id' => ['nullable', 'integer', 'exists:clients,id'],
            'remise_id' => ['nullable', 'integer', 'exists:remises,id'],
            'mode_paiement' => ['nullable', 'in:ESPECES,MOBILE_MONEY,CREDIT'],
            'reference_mobile_money' => ['nullable', 'string', 'max:60'],
            'date_echeance' => ['nullable', 'date'],
        ]);

        $vente = $this->devisService->convertirEnVente($devi, $validated, $request->user());

        return response()->json(['data' => new VenteResource($vente)], 201);
    }
}

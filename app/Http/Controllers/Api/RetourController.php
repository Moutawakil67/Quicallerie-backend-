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

    public function pertesRetoursStore(Request $request): JsonResponse
    {
        $type = $request->input('type');
        if (in_array($type, ['CASSE', 'VOL', 'PEREMPTION', 'AUTRE', 'perte_casse', 'perte_vol', 'perte_peremption'], true)) {
            $cat = match ($type) {
                'perte_casse', 'CASSE' => 'CASSE',
                'perte_vol', 'VOL' => 'VOL',
                'perte_peremption', 'PEREMPTION' => 'PEREMPTION',
                default => 'AUTRE',
            };
            $mvt = $this->retourService->enregistrerPerte([
                'produit_id' => $request->input('produit_id', $request->input('produitId')),
                'agence_id' => $request->input('agence_id', $request->input('agenceId')),
                'quantite' => $request->input('quantite'),
                'categorie_motif' => $cat,
                'motif' => $request->input('motif'),
            ], $request->user());

            return response()->json(['data' => $mvt], 201);
        }

        return $this->store($request);
    }
}

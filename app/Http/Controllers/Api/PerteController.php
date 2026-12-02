<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\RetourService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PerteController extends Controller
{
    public function __construct(private readonly RetourService $retourService)
    {
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'uuid' => ['nullable', 'uuid'],
            'produit_id' => ['required', 'integer', 'exists:produits,id'],
            'agence_id' => ['nullable', 'integer', 'exists:agences,id'],
            'quantite' => ['required', 'integer', 'min:1'],
            'categorie_motif' => ['required', 'in:CASSE,VOL,PEREMPTION,AUTRE'],
            'motif' => ['nullable', 'string', 'max:255'],
        ]);

        $mouvement = $this->retourService->enregistrerPerte($validated, $request->user());

        return response()->json(['data' => $mouvement->load(['produit:id,nom', 'agence:id,nom'])], 201);
    }
}

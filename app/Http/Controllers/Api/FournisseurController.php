<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Fournisseur;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FournisseurController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $perPage = min((int) $request->input('per_page', 20), 100);

        $fournisseurs = Fournisseur::query()
            ->with('produits:id,nom')
            ->when($request->has('actif'), fn ($q) => $q->where('actif', $request->boolean('actif')))
            ->when($request->filled('search'), fn ($q) => $q->where('nom', 'like', '%' . $request->input('search') . '%'))
            ->orderBy('nom')
            ->paginate($perPage);

        return response()->json($fournisseurs);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nom' => ['required', 'string', 'max:160'],
            'contact' => ['nullable', 'string', 'max:160'],
            'produits' => ['nullable', 'array'],
            'produits.*.produit_id' => ['required_with:produits', 'integer', 'exists:produits,id'],
            'produits.*.prix_achat_reference' => ['nullable', 'integer', 'min:0'],
        ]);

        $fournisseur = Fournisseur::create([
            'nom' => $validated['nom'],
            'contact' => $validated['contact'] ?? null,
            'actif' => true,
        ]);

        if (! empty($validated['produits'])) {
            $sync = [];
            foreach ($validated['produits'] as $p) {
                $sync[$p['produit_id']] = ['prix_achat_reference' => $p['prix_achat_reference'] ?? null];
            }
            $fournisseur->produits()->sync($sync);
        }

        return response()->json(['data' => $fournisseur->load('produits:id,nom')], 201);
    }

    public function update(Request $request, Fournisseur $fournisseur): JsonResponse
    {
        $validated = $request->validate([
            'nom' => ['sometimes', 'string', 'max:160'],
            'contact' => ['nullable', 'string', 'max:160'],
            'actif' => ['sometimes', 'boolean'],
        ]);

        $fournisseur->update($validated);

        return response()->json(['data' => $fournisseur]);
    }
}

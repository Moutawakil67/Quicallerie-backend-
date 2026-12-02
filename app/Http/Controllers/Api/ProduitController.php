<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProduitRequest;
use App\Http\Requests\UpdateProduitRequest;
use App\Http\Resources\ProduitResource;
use App\Models\Produit;
use App\Services\JournalService;
use App\Services\StockService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProduitController extends Controller
{
    public function __construct(private readonly StockService $stockService)
    {
    }

    public function index(Request $request)
    {
        $perPage = min((int) $request->input('per_page', 20), 100);
        $user = $request->user();

        $produits = Produit::query()
            ->with([
                'categorie',
                'stocks' => fn ($q) => $user->isAdmin() ? $q : $q->where('agence_id', $user->agence_id),
            ])
            ->when($request->has('actif'), fn ($q) => $q->where('actif', $request->boolean('actif')))
            ->when($request->filled('categorie_id'), fn ($q) => $q->where('categorie_id', $request->integer('categorie_id')))
            ->when($request->filled('search'), function ($q) use ($request) {
                $search = $request->input('search');
                $q->where(function ($sub) use ($search) {
                    $sub->where('nom', 'like', "%{$search}%")
                        ->orWhereHas('categorie', fn ($c) => $c->where('nom', 'like', "%{$search}%"));
                });
            })
            ->orderBy('nom')
            ->paginate($perPage);

        return ProduitResource::collection($produits);
    }

    public function store(StoreProduitRequest $request): JsonResponse
    {
        $produit = DB::transaction(function () use ($request) {
            $data = $request->safe()->except(['quantite_initial', 'agence_id']);
            $produit = Produit::create($data);

            $agenceId = $request->user()->isAdmin()
                ? $request->input('agence_id')
                : $request->user()->agence_id;

            $qteInit = (int) $request->input('quantite_initial', 0);
            if ($agenceId && $qteInit > 0) {
                $this->stockService->entree(
                    $produit->id,
                    (int) $agenceId,
                    $qteInit,
                    'MANUEL',
                    $request->user()->id,
                    ['motif' => 'Stock initial à la création du produit']
                );
            } elseif ($agenceId) {
                $this->stockService->obtenirOuCreerVerrouille($produit->id, (int) $agenceId);
            }

            return $produit->load(['categorie', 'stocks']);
        });

        return response()->json(['data' => new ProduitResource($produit)], 201);
    }

    public function show(Request $request, Produit $produit): JsonResponse
    {
        $user = $request->user();
        $produit->load([
            'categorie',
            'stocks' => fn ($q) => $user->isAdmin() ? $q : $q->where('agence_id', $user->agence_id),
        ]);

        return response()->json(['data' => new ProduitResource($produit)]);
    }

    public function update(UpdateProduitRequest $request, Produit $produit): JsonResponse
    {
        $produit->update($request->validated());

        return response()->json(['data' => new ProduitResource($produit->load('categorie'))]);
    }

    public function desactiver(Produit $produit): JsonResponse
    {
        DB::transaction(function () use ($produit) {
            $produit->update(['actif' => false]);
            JournalService::enregistrer('produit.desactiver', 'produits', $produit->id, ['nom' => $produit->nom]);
        });

        return response()->json(['data' => new ProduitResource($produit)]);
    }
}

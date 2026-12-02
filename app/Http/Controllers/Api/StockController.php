<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\StockResource;
use App\Models\Stock;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StockController extends Controller
{
    public function index(Request $request)
    {
        $perPage = min((int) $request->input('per_page', 20), 100);
        $user = $request->user();

        $stocks = Stock::query()
            ->with(['produit', 'agence'])
            ->dansPerimetre($user)
            ->when($request->filled('agence_id') && $user->isAdmin(), fn ($q) => $q->where('agence_id', $request->integer('agence_id')))
            ->when($request->filled('produit_id'), fn ($q) => $q->where('produit_id', $request->integer('produit_id')))
            ->orderBy('produit_id')
            ->paginate($perPage);

        return StockResource::collection($stocks);
    }

    public function alertes(Request $request)
    {
        $user = $request->user();

        $alertes = Stock::query()
            ->with(['produit', 'agence'])
            ->dansPerimetre($user)
            ->when($request->filled('agence_id') && $user->isAdmin(), fn ($q) => $q->where('agence_id', $request->integer('agence_id')))
            ->whereHas('produit', function ($q) {
                $q->where('actif', true)
                    ->whereColumn('stocks.quantite', '<', 'produits.stock_minimum');
            })
            ->get();

        return StockResource::collection($alertes);
    }

    public function ruptures(Request $request): JsonResponse
    {
        $user = $request->user();

        $ruptures = Stock::query()
            ->with(['produit', 'agence'])
            ->dansPerimetre($user)
            ->when($request->filled('agence_id') && $user->isAdmin(), fn ($q) => $q->where('agence_id', $request->integer('agence_id')))
            ->where('quantite', 0)
            ->get()
            ->map(function (Stock $stock) {
                $autres = Stock::with('agence:id,nom')
                    ->where('produit_id', $stock->produit_id)
                    ->where('agence_id', '!=', $stock->agence_id)
                    ->whereColumn('quantite', '>', 'quantite_reservee')
                    ->get()
                    ->map(fn (Stock $s) => [
                        'agence_id' => $s->agence_id,
                        'agence' => $s->agence?->nom,
                        'disponible' => $s->disponible(),
                    ]);

                return [
                    'produit_id' => $stock->produit_id,
                    'produit' => $stock->produit?->nom,
                    'agence_id' => $stock->agence_id,
                    'agence' => $stock->agence?->nom,
                    'disponible_autres_agences' => $autres,
                ];
            });

        return response()->json(['data' => $ruptures]);
    }
}

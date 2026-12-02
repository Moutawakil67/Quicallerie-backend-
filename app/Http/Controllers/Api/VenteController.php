<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreVenteRequest;
use App\Http\Resources\VenteResource;
use App\Models\Vente;
use App\Services\VenteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VenteController extends Controller
{
    public function __construct(private readonly VenteService $venteService)
    {
    }

    public function index(Request $request)
    {
        $perPage = min((int) $request->input('per_page', 20), 100);
        $user = $request->user();

        $ventes = Vente::query()
            ->with(['client', 'agence', 'lignes.produit'])
            ->dansPerimetre($user)
            ->when($request->filled('agence_id') && $user->isAdmin(), fn ($q) => $q->where('agence_id', $request->integer('agence_id')))
            ->when($request->filled('statut'), fn ($q) => $q->where('statut', $request->input('statut')))
            ->when($request->filled('date_debut'), fn ($q) => $q->whereDate('date_vente', '>=', $request->input('date_debut')))
            ->when($request->filled('date_fin'), fn ($q) => $q->whereDate('date_vente', '<=', $request->input('date_fin')))
            ->when($request->filled('search'), function ($q) use ($request) {
                $search = $request->input('search');
                $q->where(function ($sub) use ($search) {
                    $sub->where('numero', 'like', "%{$search}%")
                        ->orWhereHas('client', fn ($c) => $c->where('nom', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('date_vente')
            ->orderByDesc('id')
            ->paginate($perPage);

        return VenteResource::collection($ventes);
    }

    public function store(StoreVenteRequest $request): JsonResponse
    {
        $vente = $this->venteService->creer($request->validated(), $request->user());

        return response()->json(['data' => new VenteResource($vente)], 201);
    }

    public function show(Request $request, Vente $vente): JsonResponse
    {
        $user = $request->user();
        if (! $user->isAdmin() && $user->agence_id !== $vente->agence_id) {
            return response()->json(['message' => 'Accès refusé.'], 403);
        }

        return response()->json(['data' => new VenteResource($vente->load(['client', 'agence', 'lignes.produit', 'paiements']))]);
    }

    public function annuler(Request $request, Vente $vente): JsonResponse
    {
        $validated = $request->validate([
            'motif' => ['required', 'string', 'max:255'],
        ]);

        $vente = $this->venteService->annuler($vente, $validated['motif'], $request->user());

        return response()->json(['data' => new VenteResource($vente)]);
    }
}

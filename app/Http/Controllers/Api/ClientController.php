<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Services\CreditService;
use App\Services\ScoreFideliteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ClientController extends Controller
{
    public function __construct(
        private readonly CreditService $creditService,
        private readonly ScoreFideliteService $scoreService
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $perPage = min((int) $request->input('per_page', 20), 100);

        $clients = Client::query()
            ->when($request->has('actif'), fn ($q) => $q->where('actif', $request->boolean('actif')))
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->input('type')))
            ->when($request->filled('search'), function ($q) use ($request) {
                $s = $request->input('search');
                $q->where(function ($sub) use ($s) {
                    $sub->where('nom', 'like', "%{$s}%")
                        ->orWhere('telephone', 'like', "%{$s}%");
                });
            })
            ->orderBy('nom')
            ->paginate($perPage);

        return response()->json($clients);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'uuid' => ['nullable', 'uuid'],
            'nom' => ['required', 'string', 'max:160'],
            'telephone' => ['nullable', 'string', 'max:30'],
            'adresse' => ['nullable', 'string', 'max:255'],
            'type' => ['nullable', 'in:PARTICULIER,MACON,ENTREPRENEUR,AUTRE'],
        ]);

        $uuid = $validated['uuid'] ?? (string) Str::uuid();
        $existant = Client::where('uuid', $uuid)->first();
        if ($existant) {
            return response()->json(['data' => $existant], 201);
        }

        $client = Client::create([
            'uuid' => $uuid,
            'nom' => $validated['nom'],
            'telephone' => $validated['telephone'] ?? null,
            'adresse' => $validated['adresse'] ?? null,
            'type' => $validated['type'] ?? 'PARTICULIER',
            'actif' => true,
        ]);

        return response()->json(['data' => $client], 201);
    }

    public function show(Client $client): JsonResponse
    {
        return response()->json(['data' => $client]);
    }

    public function update(Request $request, Client $client): JsonResponse
    {
        $validated = $request->validate([
            'nom' => ['sometimes', 'string', 'max:160'],
            'telephone' => ['nullable', 'string', 'max:30'],
            'adresse' => ['nullable', 'string', 'max:255'],
            'type' => ['sometimes', 'in:PARTICULIER,MACON,ENTREPRENEUR,AUTRE'],
        ]);

        $client->update($validated);

        return response()->json(['data' => $client]);
    }

    public function desactiver(Client $client): JsonResponse
    {
        $client->update(['actif' => false]);

        return response()->json(['data' => $client]);
    }

    public function historique(Request $request, Client $client): JsonResponse
    {
        $user = $request->user();
        $ventes = $client->ventes()
            ->with(['lignes.produit:id,nom', 'agence:id,nom', 'paiements'])
            ->when(! $user->isAdmin(), fn ($q) => $q->where('agence_id', $user->agence_id))
            ->orderByDesc('date_vente')
            ->get();

        return response()->json([
            'data' => [
                'client' => $client,
                'ventes' => $ventes,
            ],
        ]);
    }

    public function dettes(Request $request, Client $client): JsonResponse
    {
        $user = $request->user();
        $agenceId = $user->isAdmin() ? ($request->filled('agence_id') ? $request->integer('agence_id') : null) : $user->agence_id;

        return response()->json(['data' => $this->creditService->dettesClient($client, $agenceId)]);
    }

    public function classement(Request $request): JsonResponse
    {
        $user = $request->user();
        $agenceId = $user->isAdmin() ? ($request->filled('agence_id') ? $request->integer('agence_id') : null) : $user->agence_id;
        $limit = min((int) $request->input('limit', 10), 100);

        return response()->json(['data' => $this->scoreService->classement($agenceId, $limit)]);
    }
}

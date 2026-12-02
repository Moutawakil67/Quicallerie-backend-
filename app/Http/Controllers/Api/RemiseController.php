<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Remise;
use App\Services\RemiseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RemiseController extends Controller
{
    public function __construct(private readonly RemiseService $remiseService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $perPage = min((int) $request->input('per_page', 20), 100);
        $user = $request->user();

        $remises = Remise::query()
            ->with(['agence:id,nom', 'demandeur:id,nom', 'approbateur:id,nom'])
            ->dansPerimetre($user)
            ->when($request->filled('agence_id') && $user->isAdmin(), fn ($q) => $q->where('agence_id', $request->integer('agence_id')))
            ->when($request->filled('statut'), fn ($q) => $q->where('statut', $request->input('statut')))
            ->orderByDesc('created_at')
            ->paginate($perPage);

        return response()->json($remises);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'agence_id' => ['nullable', 'integer', 'exists:agences,id'],
            'montant' => ['required', 'integer', 'min:1'],
            'pourcentage' => ['required', 'numeric', 'gt:0', 'lte:100'],
            'motif' => ['nullable', 'string', 'max:255'],
        ]);

        $remise = $this->remiseService->demander($validated, $request->user());

        return response()->json(['data' => $remise], 201);
    }

    public function show(Request $request, Remise $remise): JsonResponse
    {
        if (! $request->user()->isAdmin() && $request->user()->agence_id !== $remise->agence_id) {
            return response()->json(['message' => 'Accès refusé.'], 403);
        }

        return response()->json(['data' => $remise->load(['agence', 'demandeur', 'approbateur'])]);
    }

    public function approuver(Request $request, Remise $remise): JsonResponse
    {
        $remise = $this->remiseService->approuver($remise, $request->user());

        return response()->json(['data' => $remise]);
    }

    public function refuser(Request $request, Remise $remise): JsonResponse
    {
        $validated = $request->validate([
            'motif' => ['nullable', 'string', 'max:255'],
        ]);

        $remise = $this->remiseService->refuser($remise, $validated['motif'] ?? null, $request->user());

        return response()->json(['data' => $remise]);
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\SyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SyncController extends Controller
{
    public function __construct(private readonly SyncService $syncService)
    {
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'operations' => ['required', 'array', 'min:1'],
            'operations.*.uuid' => ['required', 'uuid'],
            'operations.*.type' => ['required', 'in:client,vente,paiement,depense,retour,mouvement'],
            'operations.*.payload' => ['required', 'array'],
        ]);

        $resultats = $this->syncService->synchroniser($validated['operations'], $request->user());

        return response()->json(['data' => $resultats]);
    }
}

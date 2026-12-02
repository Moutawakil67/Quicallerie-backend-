<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\MetierException;
use App\Http\Controllers\Controller;
use App\Models\Depense;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class DepenseController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $perPage = min((int) $request->input('per_page', 20), 100);
        $user = $request->user();

        $depenses = Depense::query()
            ->with(['agence:id,nom', 'user:id,nom'])
            ->dansPerimetre($user)
            ->when($request->filled('agence_id') && $user->isAdmin(), fn ($q) => $q->where('agence_id', $request->integer('agence_id')))
            ->when($request->filled('date_debut'), fn ($q) => $q->whereDate('date_depense', '>=', $request->input('date_debut')))
            ->when($request->filled('date_fin'), fn ($q) => $q->whereDate('date_depense', '<=', $request->input('date_fin')))
            ->orderByDesc('date_depense')
            ->paginate($perPage);

        return response()->json($depenses);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'uuid' => ['nullable', 'uuid'],
            'agence_id' => ['nullable', 'integer', 'exists:agences,id'],
            'date_depense' => ['nullable', 'date'],
            'montant' => ['required', 'integer', 'min:1'],
            'libelle' => ['required', 'string', 'max:255'],
            'categorie' => ['nullable', 'string', 'max:60'],
        ]);

        $uuid = $validated['uuid'] ?? (string) Str::uuid();
        if ($existante = Depense::where('uuid', $uuid)->first()) {
            return response()->json(['data' => $existante], 201);
        }

        $user = $request->user();
        $agenceId = $user->isAdmin() ? (int) ($validated['agence_id'] ?? 0) : (int) $user->agence_id;
        if ($agenceId <= 0) {
            throw new MetierException('Une agence est requise.', 'AGENCE_REQUISE', 422);
        }

        $depense = Depense::create([
            'uuid' => $uuid,
            'agence_id' => $agenceId,
            'user_id' => $user->id,
            'date_depense' => $validated['date_depense'] ?? now()->toDateString(),
            'montant' => $validated['montant'],
            'libelle' => $validated['libelle'],
            'categorie' => $validated['categorie'] ?? null,
        ]);

        return response()->json(['data' => $depense], 201);
    }
}

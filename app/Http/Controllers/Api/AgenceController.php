<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAgenceRequest;
use App\Http\Requests\UpdateAgenceRequest;
use App\Http\Resources\AgenceResource;
use App\Models\Agence;
use App\Services\JournalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AgenceController extends Controller
{
    public function index(Request $request)
    {
        $perPage = min((int) $request->input('per_page', 20), 100);

        $agences = Agence::query()
            ->when(! $request->user()->isAdmin(), fn ($q) => $q->where('id', $request->user()->agence_id))
            ->when($request->filled('search'), function ($query) use ($request) {
                $query->where('nom', 'like', '%' . $request->input('search') . '%');
            })
            ->when($request->has('actif'), fn ($q) => $q->where('actif', $request->boolean('actif')))
            ->orderBy('nom')
            ->paginate($perPage);

        return AgenceResource::collection($agences);
    }

    public function store(StoreAgenceRequest $request): JsonResponse
    {
        $agence = DB::transaction(function () use ($request) {
            $agence = Agence::create($request->validated());
            JournalService::enregistrer('agence.creer', 'agences', $agence->id, ['nom' => $agence->nom], $agence->id);

            return $agence;
        });

        return (new AgenceResource($agence))->response()->setStatusCode(201);
    }

    public function show(Request $request, Agence $agence): JsonResponse
    {
        if (! $request->user()->isAdmin() && $request->user()->agence_id !== $agence->id) {
            return response()->json(['message' => 'Accès refusé.'], 403);
        }

        return response()->json(['data' => new AgenceResource($agence)]);
    }

    public function update(UpdateAgenceRequest $request, Agence $agence): JsonResponse
    {
        $agence = DB::transaction(function () use ($request, $agence) {
            $agence->update($request->validated());
            JournalService::enregistrer('agence.modifier', 'agences', $agence->id, ['nom' => $agence->nom], $agence->id);

            return $agence;
        });

        return response()->json(['data' => new AgenceResource($agence)]);
    }

    public function desactiver(Agence $agence): JsonResponse
    {
        DB::transaction(function () use ($agence) {
            $agence->update(['actif' => false]);
            JournalService::enregistrer('agence.desactiver', 'agences', $agence->id, ['nom' => $agence->nom], $agence->id);
        });

        return response()->json(['data' => new AgenceResource($agence)]);
    }
}

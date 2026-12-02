<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ClotureCaisse;
use App\Services\ClotureService;
use App\Services\PdfService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ClotureController extends Controller
{
    public function __construct(
        private readonly ClotureService $clotureService,
        private readonly PdfService $pdfService
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $perPage = min((int) $request->input('per_page', 20), 100);
        $user = $request->user();

        $clotures = ClotureCaisse::query()
            ->with(['agence:id,nom', 'user:id,nom'])
            ->dansPerimetre($user)
            ->when($request->filled('agence_id') && $user->isAdmin(), fn ($q) => $q->where('agence_id', $request->integer('agence_id')))
            ->orderByDesc('date_cloture')
            ->paginate($perPage);

        return response()->json($clotures);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'uuid' => ['nullable', 'uuid'],
            'agence_id' => ['nullable', 'integer', 'exists:agences,id'],
            'date_cloture' => ['nullable', 'date'],
        ]);

        $cloture = $this->clotureService->cloturer($validated, $request->user());

        return response()->json(['data' => $cloture], 201);
    }

    public function show(Request $request, ClotureCaisse $cloture): JsonResponse
    {
        if (! $request->user()->isAdmin() && $request->user()->agence_id !== $cloture->agence_id) {
            return response()->json(['message' => 'Accès refusé.'], 403);
        }

        return response()->json(['data' => $cloture->load(['agence', 'user'])]);
    }

    public function pdf(Request $request, ClotureCaisse $cloture): Response
    {
        $doc = $this->pdfService->genererDocument('cloture', $cloture->id, $request->user());

        return response($doc['content'], 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$doc['filename']}\"",
        ]);
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Vente;
use App\Services\CreditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaiementController extends Controller
{
    public function __construct(private readonly CreditService $creditService)
    {
    }

    public function store(Request $request, Vente $vente): JsonResponse
    {
        $validated = $request->validate([
            'uuid' => ['nullable', 'uuid'],
            'montant' => ['required', 'integer', 'min:1'],
            'mode' => ['required', 'in:ESPECES,MOBILE_MONEY'],
            'reference' => ['nullable', 'string', 'max:60'],
            'date_paiement' => ['nullable', 'date'],
        ]);

        $paiement = $this->creditService->enregistrerPaiement($vente, $validated, $request->user());

        return response()->json(['data' => $paiement], 201);
    }
}

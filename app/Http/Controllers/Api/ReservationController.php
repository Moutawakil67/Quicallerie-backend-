<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\VenteResource;
use App\Models\Reservation;
use App\Services\ReservationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReservationController extends Controller
{
    public function __construct(private readonly ReservationService $reservationService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $perPage = min((int) $request->input('per_page', 20), 100);
        $user = $request->user();

        $reservations = Reservation::query()
            ->with(['client:id,nom', 'agence:id,nom', 'lignes.produit:id,nom'])
            ->dansPerimetre($user)
            ->when($request->filled('statut'), fn ($q) => $q->where('statut', $request->input('statut')))
            ->orderByDesc('date_reservation')
            ->paginate($perPage);

        return response()->json($reservations);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'uuid' => ['nullable', 'uuid'],
            'agence_id' => ['nullable', 'integer', 'exists:agences,id'],
            'client_id' => ['required', 'integer', 'exists:clients,id'],
            'lignes' => ['required', 'array', 'min:1'],
            'lignes.*.produit_id' => ['required', 'integer', 'exists:produits,id'],
            'lignes.*.quantite' => ['required', 'integer', 'min:1'],
        ]);

        $reservation = $this->reservationService->creer($validated, $request->user());

        return response()->json(['data' => $reservation], 201);
    }

    public function show(Request $request, Reservation $reservation): JsonResponse
    {
        if (! $request->user()->isAdmin() && $request->user()->agence_id !== $reservation->agence_id) {
            return response()->json(['message' => 'Accès refusé.'], 403);
        }

        return response()->json(['data' => $reservation->load(['lignes.produit', 'client', 'agence'])]);
    }

    public function liberer(Request $request, Reservation $reservation): JsonResponse
    {
        $reservation = $this->reservationService->liberer($reservation, $request->user(), 'ANNULEE');

        return response()->json(['data' => $reservation]);
    }

    public function honorer(Request $request, Reservation $reservation): JsonResponse
    {
        $validated = $request->validate([
            'uuid' => ['nullable', 'uuid'],
            'remise_id' => ['nullable', 'integer', 'exists:remises,id'],
            'mode_paiement' => ['nullable', 'in:ESPECES,MOBILE_MONEY,CREDIT'],
            'reference_mobile_money' => ['nullable', 'string', 'max:60'],
            'date_echeance' => ['nullable', 'date'],
        ]);

        $vente = $this->reservationService->honorer($reservation, $validated, $request->user());

        return response()->json(['data' => new VenteResource($vente)], 201);
    }
}

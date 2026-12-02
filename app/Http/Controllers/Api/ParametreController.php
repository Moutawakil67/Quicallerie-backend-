<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Parametre;
use App\Services\JournalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ParametreController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(['data' => Parametre::orderBy('cle')->get()]);
    }

    public function update(Request $request, string $cle): JsonResponse
    {
        $parametre = Parametre::where('cle', $cle)->firstOrFail();

        $validated = $request->validate([
            'valeur' => ['required', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($parametre, $validated, $request) {
            $ancien = $parametre->valeur;
            $parametre->update([
                'valeur' => $validated['valeur'],
                'modifie_par_user_id' => $request->user()->id,
            ]);

            JournalService::enregistrer('parametre.modifier', 'parametres', $parametre->id, [
                'cle' => $parametre->cle,
                'ancien' => $ancien,
                'nouveau' => $validated['valeur'],
            ]);
        });

        return response()->json(['data' => $parametre->fresh()]);
    }

    public function updateBulk(Request $request): JsonResponse
    {
        $mapping = [
            'plafondRemiseCaissier' => 'remise.plafond.CAISSIER',
            'plafondRemiseResponsable' => 'remise.plafond.RESPONSABLE',
            'plafondRemiseAdmin' => 'remise.plafond.ADMIN',
            'dureeReservationJours' => 'reservation.duree_jours',
            'tvaTaux' => 'tva.taux',
        ];

        DB::transaction(function () use ($request, $mapping) {
            foreach ($request->all() as $key => $value) {
                $cle = $mapping[$key] ?? $key;
                $param = Parametre::where('cle', $cle)->first();
                if ($param && $value !== null) {
                    $param->update([
                        'valeur' => (string) $value,
                        'modifie_par_user_id' => $request->user()->id,
                    ]);
                    JournalService::enregistrer('parametre.modifier', 'parametres', $param->id, [
                        'cle' => $cle,
                        'nouveau' => (string) $value,
                    ]);
                }
            }
        });

        return response()->json(['data' => Parametre::orderBy('cle')->get()]);
    }
}

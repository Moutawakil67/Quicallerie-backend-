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
}

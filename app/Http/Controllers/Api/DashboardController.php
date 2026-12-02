<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(private readonly DashboardService $dashboardService)
    {
    }

    public function direction(Request $request): JsonResponse
    {
        $agenceId = $request->filled('agence_id') ? $request->integer('agence_id') : null;

        return response()->json(['data' => $this->dashboardService->direction($agenceId)]);
    }

    public function agence(Request $request): JsonResponse
    {
        $agenceId = $request->filled('agence_id') ? $request->integer('agence_id') : null;

        return response()->json(['data' => $this->dashboardService->agence($request->user(), $agenceId)]);
    }

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $agenceId = $request->filled('agence_id') ? $request->integer('agence_id') : null;

        if ($user->isAdmin() && ! $agenceId) {
            return response()->json(['data' => $this->dashboardService->direction(null)]);
        }

        return response()->json(['data' => $this->dashboardService->agence($user, $agenceId)]);
    }
}

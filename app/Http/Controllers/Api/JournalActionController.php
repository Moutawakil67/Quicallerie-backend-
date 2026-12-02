<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\JournalAction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class JournalActionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $perPage = min((int) $request->input('per_page', 20), 100);

        $logs = JournalAction::query()
            ->with(['user:id,nom,email', 'agence:id,nom'])
            ->when(! $request->user()->isAdmin(), fn ($q) => $q->where('agence_id', $request->user()->agence_id))
            ->when($request->filled('agence_id') && $request->user()->isAdmin(), fn ($q) => $q->where('agence_id', $request->integer('agence_id')))
            ->when($request->filled('action'), fn ($q) => $q->where('action', $request->input('action')))
            ->when($request->filled('entite'), fn ($q) => $q->where('entite', $request->input('entite')))
            ->when($request->filled('user_id'), fn ($q) => $q->where('user_id', $request->integer('user_id')))
            ->when($request->filled('date_debut'), fn ($q) => $q->whereDate('created_at', '>=', $request->input('date_debut')))
            ->when($request->filled('date_fin'), fn ($q) => $q->whereDate('created_at', '<=', $request->input('date_fin')))
            ->orderByDesc('id')
            ->paginate($perPage);

        return response()->json($logs);
    }
}

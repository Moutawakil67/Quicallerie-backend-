<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUtilisateurRequest;
use App\Http\Requests\UpdateUtilisateurRequest;
use App\Http\Resources\UtilisateurResource;
use App\Mail\CompteCreeMail;
use App\Models\Role;
use App\Models\User;
use App\Services\JournalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class UtilisateurController extends Controller
{
    public function index(Request $request)
    {
        $perPage = min((int) $request->input('per_page', 20), 100);

        $users = User::query()
            ->with(['role', 'agence'])
            ->dansPerimetre($request->user())
            ->when($request->filled('agence_id') && $request->user()->isAdmin(), fn ($q) => $q->where('agence_id', $request->integer('agence_id')))
            ->when($request->filled('search'), function ($q) use ($request) {
                $search = $request->input('search');
                $q->where(function ($sub) use ($search) {
                    $sub->where('nom', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->orderBy('nom')
            ->paginate($perPage);

        return UtilisateurResource::collection($users);
    }

    public function store(StoreUtilisateurRequest $request): JsonResponse
    {
        $user = DB::transaction(function () use ($request) {
            $user = User::create([
                'nom' => $request->nom,
                'email' => $request->email,
                'password' => $request->password,
                'role_id' => $request->role_id,
                'agence_id' => $request->agence_id,
                'actif' => $request->boolean('actif', true),
            ]);

            $user->load(['role', 'agence']);

            JournalService::enregistrer(
                'utilisateur.creer',
                'users',
                $user->id,
                ['nom' => $user->nom, 'role' => $user->role?->code],
                $user->agence_id
            );

            return $user;
        });

        try {
            Mail::to($user->email)->send(new CompteCreeMail($user));
        } catch (Throwable $e) {
            Log::warning('Envoi email création compte échoué : ' . $e->getMessage());
        }

        return response()->json(['data' => new UtilisateurResource($user)], 201);
    }

    public function show(Request $request, User $utilisateur): JsonResponse
    {
        if (! $request->user()->isAdmin() && $request->user()->agence_id !== $utilisateur->agence_id) {
            return response()->json(['message' => 'Accès refusé.'], 403);
        }

        return response()->json(['data' => new UtilisateurResource($utilisateur->load(['role', 'agence']))]);
    }

    public function update(UpdateUtilisateurRequest $request, User $utilisateur): JsonResponse
    {
        $utilisateur = DB::transaction(function () use ($request, $utilisateur) {
            $oldRoleId = $utilisateur->role_id;

            $data = array_filter([
                'nom' => $request->input('nom'),
                'email' => $request->input('email'),
                'role_id' => $request->input('role_id'),
                'agence_id' => $request->has('agence_id') ? $request->input('agence_id') : $utilisateur->agence_id,
            ], fn ($v) => $v !== null);

            if ($request->has('agence_id') && $request->input('agence_id') === null) {
                $data['agence_id'] = null;
            }

            if ($request->has('actif')) {
                $data['actif'] = $request->boolean('actif');
            }

            if ($request->filled('password')) {
                $data['password'] = $request->input('password');
            }

            $utilisateur->update($data);
            $utilisateur->load(['role', 'agence']);

            if ($request->filled('role_id') && (int) $request->input('role_id') !== $oldRoleId) {
                JournalService::enregistrer(
                    'utilisateur.changer_role',
                    'users',
                    $utilisateur->id,
                    ['nouveau_role' => $utilisateur->role?->code],
                    $utilisateur->agence_id
                );
            }

            return $utilisateur;
        });

        return response()->json(['data' => new UtilisateurResource($utilisateur)]);
    }

    public function activation(Request $request, User $utilisateur): JsonResponse
    {
        if (! $request->user()->isAdmin()) {
            return response()->json(['message' => 'Désactivation réservée à l\'administrateur.'], 403);
        }

        $newStatus = $request->has('actif') ? $request->boolean('actif') : ! $utilisateur->actif;

        if ($request->user()->id === $utilisateur->id && ! $newStatus) {
            return response()->json(['message' => 'Un administrateur ne peut pas se désactiver lui-même.'], 403);
        }

        DB::transaction(function () use ($utilisateur, $newStatus) {
            $utilisateur->update(['actif' => $newStatus]);

            if (! $newStatus) {
                $utilisateur->tokens()->delete();
            }

            $action = $newStatus ? 'utilisateur.activer' : 'utilisateur.desactiver';
            JournalService::enregistrer($action, 'users', $utilisateur->id, null, $utilisateur->agence_id);
        });

        return response()->json(['data' => new UtilisateurResource($utilisateur->load(['role', 'agence']))]);
    }

    public function changerRole(Request $request, User $utilisateur): JsonResponse
    {
        $validated = $request->validate([
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'agence_id' => ['nullable', 'integer', 'exists:agences,id'],
        ]);

        $role = Role::findOrFail($validated['role_id']);
        $agenceId = $role->code === Role::ADMIN ? null : ($validated['agence_id'] ?? $utilisateur->agence_id);

        if ($role->code !== Role::ADMIN && ! $agenceId) {
            return response()->json([
                'message' => 'Une agence est requise pour ce rôle.',
                'errors' => ['agence_id' => ['Une agence est requise pour ce rôle.']],
            ], 422);
        }

        DB::transaction(function () use ($utilisateur, $role, $agenceId) {
            $utilisateur->update([
                'role_id' => $role->id,
                'agence_id' => $agenceId,
            ]);

            JournalService::enregistrer(
                'utilisateur.changer_role',
                'users',
                $utilisateur->id,
                ['nouveau_role' => $role->code],
                $agenceId
            );
        });

        return response()->json(['data' => new UtilisateurResource($utilisateur->load(['role', 'agence']))]);
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUtilisateurRequest;
use App\Http\Requests\UpdateUtilisateurRequest;
use App\Http\Resources\UserResource;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\ValidationException;

class UtilisateurController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $utilisateurs = User::query()
            ->with(['role', 'agence'])
            ->when($request->filled('agence_id'), fn ($q) => $q->where('agence_id', $request->integer('agence_id')))
            ->when($request->filled('role'), fn ($q) => $q->whereHas('role', fn ($r) => $r->where('code', $request->string('role'))))
            ->orderBy('nom')
            ->paginate(20);

        return UserResource::collection($utilisateurs);
    }

    public function store(StoreUtilisateurRequest $request): JsonResponse
    {
        $utilisateur = User::create($request->validated());

        return (new UserResource($utilisateur->load(['role', 'agence'])))
            ->response()
            ->setStatusCode(201);
    }

    public function show(User $utilisateur): UserResource
    {
        return new UserResource($utilisateur->load(['role', 'agence']));
    }

    public function update(UpdateUtilisateurRequest $request, User $utilisateur): UserResource
    {
        $data = $request->validated();

        if (empty($data['password'])) {
            unset($data['password']);
        }

        $utilisateur->update($data);

        return new UserResource($utilisateur->fresh()->load(['role', 'agence']));
    }

    public function activation(Request $request, User $utilisateur): UserResource|JsonResponse
    {
        $validated = $request->validate(['actif' => ['required', 'boolean']]);

        if ($utilisateur->is($request->user())) {
            return response()->json(['message' => 'Vous ne pouvez pas modifier votre propre activation.'], 422);
        }

        if (! $validated['actif'] && $utilisateur->estAdmin() && $this->nombreAdminsActifs() <= 1) {
            return response()->json(['message' => 'Impossible : il doit rester au moins un administrateur actif.'], 422);
        }

        $utilisateur->update(['actif' => $validated['actif']]);

        if (! $utilisateur->actif) {
            $utilisateur->tokens()->delete();
        }

        return new UserResource($utilisateur->load(['role', 'agence']));
    }

    private function nombreAdminsActifs(): int
    {
        return User::actif()
            ->whereHas('role', fn ($q) => $q->where('code', Role::ADMIN))
            ->count();
    }
}
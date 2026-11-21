<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Identifiants incorrects.'],
            ]);
        }

        if (! $user->actif) {
            return response()->json(['message' => 'Compte désactivé.'], 403);
        }

        $user->forceFill(['derniere_connexion' => now()])->save();

        $token = $user->createToken('api')->plainTextToken;

        return response()->json([
            'token'       => $token,
            'user'        => new UserResource($user->load(['role', 'agence'])),
            'permissions' => $user->permissionCodes(),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(null, 204);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load(['role', 'agence']);

        return response()->json([
            'user'        => new UserResource($user),
            'permissions' => $user->permissionCodes(),
        ]);
    }
}
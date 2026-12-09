<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Resources\CurrentUserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /** POST /api/login : vérifie les identifiants et renvoie un jeton Sanctum. */
    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::where('email', $request->validated('email'))->first();

        if (! $user || ! Hash::check($request->validated('password'), $user->password)) {
            // Même message que l'e-mail existe ou non : on ne révèle pas les comptes.
            throw ValidationException::withMessages([
                'email' => 'Ces identifiants ne correspondent à aucun compte.',
            ]);
        }

        $token = $user->createToken($request->validated('device_name', 'api'));

        return response()->json([
            'token' => $token->plainTextToken,
            'user' => new CurrentUserResource($user),
        ]);
    }

    /** POST /api/logout : révoque uniquement le jeton utilisé pour cette requête. */
    public function logout(Request $request): Response
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }

    /** GET /api/me */
    public function me(Request $request): CurrentUserResource
    {
        return new CurrentUserResource($request->user());
    }
}

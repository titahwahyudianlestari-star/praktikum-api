<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * Register a new user.
     */
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::create($validated)->refresh();

        return response()->json([
            'message' => 'Registrasi berhasil.',
            'data' => $this->userData($user),
        ], 201);
    }

    /**
     * Authenticate a user and issue a scoped access token.
     */
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::query()
            ->where('email', $credentials['email'])
            ->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return response()->json([
                'message' => 'Email atau password tidak sesuai.',
            ], 401);
        }

        $token = $user->createToken(
            'praktikum-api',
            $this->scopesFor($user),
        );

        return response()->json([
            'message' => 'Login berhasil.',
            'token_type' => 'Bearer',
            'access_token' => $token->accessToken,
            'data' => $this->userData($user),
        ]);
    }

    /**
     * Return the authenticated user's profile.
     */
    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $this->userData($request->user()),
        ]);
    }

    /**
     * Revoke the access token used for the current request.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->token()?->revoke();

        return response()->json([
            'message' => 'Logout berhasil.',
        ]);
    }

    /**
     * Determine token scopes from the user's role.
     *
     * @return array<int, string>
     */
    private function scopesFor(User $user): array
    {
        if ($user->role === 'admin') {
            return [
                'blogs:read',
                'blogs:create',
                'blogs:update',
                'blogs:delete',
            ];
        }

        return [
            'blogs:read',
            'blogs:create',
            'blogs:update:own',
            'blogs:delete:own',
        ];
    }

    /**
     * Return safe user attributes for API responses.
     *
     * @return array{id: int, name: string, email: string, role: string}
     */
    private function userData(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
        ];
    }
}

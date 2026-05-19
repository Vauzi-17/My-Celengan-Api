<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ApiToken;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    use Concerns;

    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'username' => ['nullable', 'string', 'max:255'],
            'name' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        $username = $validated['username'] ?? $validated['name'] ?? explode('@', $validated['email'])[0];

        $user = User::query()->create([
            'name' => $username,
            'username' => $username,
            'email' => $validated['email'],
            'password' => $validated['password'],
            'photo_url' => strtoupper(substr($username, 0, 1)),
            'saldo' => 0,
            'total_income' => 0,
            'total_expense' => 0,
        ]);

        return response()->json([
            'token' => ApiToken::issueFor($user),
            'user' => $this->userPayload($user),
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::query()->where('email', $validated['email'])->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Email atau password salah.'],
            ]);
        }

        return response()->json([
            'token' => ApiToken::issueFor($user),
            'user' => $this->userPayload($user),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        ApiToken::deleteFromRequest($request);

        return response()->json(['message' => 'Logged out']);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $this->userOrFail($request);

        if ($user instanceof JsonResponse) {
            return $user;
        }

        return response()->json(['user' => $this->userPayload($user)]);
    }
}

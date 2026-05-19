<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    use Concerns;

    public function update(Request $request): JsonResponse
    {
        $user = $this->userOrFail($request);

        if ($user instanceof JsonResponse) {
            return $user;
        }

        $validated = $request->validate([
            'username' => ['nullable', 'string', 'min:3', 'max:255'],
            'name' => ['nullable', 'string', 'min:3', 'max:255'],
        ]);

        $username = $validated['username'] ?? $validated['name'] ?? $user->username ?? $user->name;

        $user->forceFill([
            'name' => $username,
            'username' => $username,
            'photo_url' => strtoupper(substr($username, 0, 1)),
        ])->save();

        return response()->json(['user' => $this->userPayload($user->refresh())]);
    }

    public function changePassword(Request $request): JsonResponse
    {
        $user = $this->userOrFail($request);

        if ($user instanceof JsonResponse) {
            return $user;
        }

        $validated = $request->validate([
            'password' => ['required', 'string', 'min:6'],
        ]);

        $user->forceFill(['password' => $validated['password']])->save();

        return response()->json(['message' => 'Password updated']);
    }
}

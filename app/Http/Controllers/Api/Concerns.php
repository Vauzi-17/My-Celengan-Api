<?php

namespace App\Http\Controllers\Api;

use App\Models\ApiToken;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

trait Concerns
{
    protected function userOrFail(Request $request): User|JsonResponse
    {
        $user = ApiToken::userFromRequest($request);

        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        return $user;
    }

    protected function userPayload(User $user): array
    {
        return [
            'id' => (string) $user->id,
            'name' => $user->name,
            'username' => $user->username ?: $user->name,
            'email' => $user->email,
            'photo_url' => $user->photo_url ?: strtoupper(substr($user->username ?: $user->name, 0, 1)),
            'saldo' => (int) $user->saldo,
            'total_income' => (int) $user->total_income,
            'total_expense' => (int) $user->total_expense,
        ];
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ApiToken extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'token',
        'last_used_at',
    ];

    protected function casts(): array
    {
        return [
            'last_used_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function issueFor(User $user, string $name = 'android'): string
    {
        $plainToken = Str::random(80);

        $user->apiTokens()->create([
            'name' => $name,
            'token' => hash('sha256', $plainToken),
        ]);

        return $plainToken;
    }

    public static function userFromRequest(Request $request): ?User
    {
        $plainToken = $request->bearerToken();

        if (! $plainToken) {
            return null;
        }

        $token = static::query()
            ->where('token', hash('sha256', $plainToken))
            ->first();

        if (! $token) {
            return null;
        }

        $token->forceFill(['last_used_at' => now()])->save();

        return $token->user;
    }

    public static function deleteFromRequest(Request $request): void
    {
        $plainToken = $request->bearerToken();

        if ($plainToken) {
            static::query()->where('token', hash('sha256', $plainToken))->delete();
        }
    }
}

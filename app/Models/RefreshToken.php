<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class RefreshToken extends Model
{
    protected $fillable = [
        'token',
        'user_id',
        'expires_at',
        'last_used_at',
        'revoked',
        'ip_address',
        'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'last_used_at' => 'datetime',
            'revoked' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isValid(): bool
    {
        return !$this->revoked && $this->expires_at->isFuture();
    }

    public function revoke(): void
    {
        $this->update(['revoked' => true]);
    }

    public function markAsUsed(): void
    {
        $this->update(['last_used_at' => now()]);
    }

    public static function generateForUser(User $user, int $days = 7): self
    {
        return self::create([
            'user_id' => $user->id,
            'token' => hash('sha256', Str::random(80)),
            'expires_at' => now()->addDays($days),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }

    public static function findValidToken(string $token): ?self
    {
        return self::where('token', $token)
            ->where('revoked', false)
            ->where('expires_at', '>', now())
            ->first();
    }

    public static function revokeAllForUser(User $user): void
    {
        self::where('user_id', $user->id)->update(['revoked' => true]);
    }
}
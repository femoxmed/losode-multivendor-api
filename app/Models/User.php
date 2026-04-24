<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Symfony\Component\HttpKernel\Exception\HttpException;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens;
    use HasFactory;
    use Notifiable;

    public const ROLE_ADMIN = 'admin';
    public const ROLE_VENDOR = 'vendor';
    public const ROLE_USER = 'user';

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'slug',
        'slug_updated_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'email_verified_at' => 'datetime',
            'slug_updated_at' => 'datetime',
        ];
    }

    public function products()
    {
        return $this->hasMany(Product::class, 'vendor_id');
    }

    public function orders()
    {
        return $this->hasMany(Order::class, 'vendor_id');
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isVendor(): bool
    {
        return $this->role === self::ROLE_VENDOR;
    }
    
    public function isUser(): bool
    {
        return $this->role === self::ROLE_USER;
    }

    public function canChangeSlug(): bool
    {
        if (!$this->isVendor()) {
            return true;
        }

        if (!$this->slug_updated_at) {
            return true;
        }

        return Carbon::now()->greaterThan($this->slug_updated_at->addHours(24));
    }

    public function updateSlug(string $newSlug): bool
    {
        if (!$this->canChangeSlug()) {
            throw new HttpException(429, 'Vendor slug can only be changed once every 24 hours.');
        }

        $this->slug = $newSlug;
        $this->slug_updated_at = Carbon::now();
        
        return $this->save();
    }

    protected static function booted(): void
    {
        static::creating(function (User $user) {
            if (empty($user->slug)) {
                $user->slug = Str::slug($user->name);
                
                // Ensure unique slug
                $count = 0;
                while (static::where('slug', $user->slug)->exists()) {
                    $count++;
                    $user->slug = Str::slug($user->name) . '-' . $count;
                }
            }
        });

        static::updating(function (User $user) {
            if ($user->isDirty('name') && !$user->isDirty('slug')) {
                if ($user->canChangeSlug()) {
                    $newSlug = Str::slug($user->name);
                    
                    // Ensure unique slug
                    $count = 0;
                    $originalSlug = $newSlug;
                    while (static::where('slug', $newSlug)->where('id', '!=', $user->id)->exists()) {
                        $count++;
                        $newSlug = $originalSlug . '-' . $count;
                    }

                    $user->slug = $newSlug;
                    $user->slug_updated_at = Carbon::now();
                }
            }
        });
    }
}

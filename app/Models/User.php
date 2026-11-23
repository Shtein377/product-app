<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;


#[Fillable([
    'name',
    'email',
    'password',
    'timezone',
    'notify_email',
    'notify_max',
    'max_user_id',
    'vk_id',
])]
#[Hidden([
    'password',
    'remember_token',
    'max_user_id',
    'vk_id',
])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'notify_email' => 'boolean',
            'notify_max' => 'boolean',
            'vk_id' => 'integer',
        ];
    }

    public function children(): BelongsToMany
    {
        return $this->belongsToMany(Child::class)
            ->withPivot('role')
            ->withTimestamps();
    }
}

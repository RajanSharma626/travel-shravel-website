<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'username',
        'user_type',
        'phone_number',
        'about_yourself',
        'street_address',
        'city',
        'state',
        'country',
        'zip_code',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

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
        ];
    }

    /**
     * Determine whether this user has an agent / partner account.
     */
    public function isAgent(): bool
    {
        return in_array(strtolower((string) $this->user_type), ['partner', 'agent'], true);
    }

    /**
     * Determine whether the given (or currently authenticated) user is an agent / partner.
     */
    public static function currentUserIsAgent(?\Illuminate\Contracts\Auth\Authenticatable $user = null): bool
    {
        $resolved = $user ?? auth()->user();

        return $resolved instanceof self && $resolved->isAgent();
    }
}

<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

// `role` is deliberately NOT fillable: it is only changed by trusted code (seeders, admin approval).
#[Fillable(['name', 'email', 'phone', 'saved_address', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $attributes = [
        'role' => 'customer',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
        ];
    }

    /** The stylist page, for users with the stylist role. */
    public function stylist(): HasOne
    {
        return $this->hasOne(Stylist::class);
    }

    /** Bookings made by this user as a customer. */
    public function stylistApplications(): HasMany
    {
        return $this->hasMany(StylistApplication::class)->latest()->latest('id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'customer_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class, 'customer_id');
    }

    public function hasRole(Role|string ...$roles): bool
    {
        foreach ($roles as $role) {
            if ($this->role === ($role instanceof Role ? $role : Role::from($role))) {
                return true;
            }
        }

        return false;
    }

    public function isCustomer(): bool
    {
        return $this->role === Role::Customer;
    }

    public function isStylist(): bool
    {
        return $this->role === Role::Stylist;
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    /** Where this user lands after logging in. */
    public function homeUrl(): string
    {
        return route($this->role->homeRoute());
    }

    public function firstName(): string
    {
        return strtok(trim($this->name), ' ') ?: 'there';
    }
}

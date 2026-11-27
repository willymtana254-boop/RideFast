<?php

namespace App\Models;

use App\Support\Phone;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $fillable = ['name', 'phone', 'password', 'role', 'phone_verified_at'];
    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'phone_verified_at' => 'datetime'];
    }

    public function rider(): HasOne
    {
        return $this->hasOne(Rider::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function getPhoneDisplayAttribute(): string
    {
        return Phone::display($this->phone);
    }
}

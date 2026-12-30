<?php

namespace App\Models;

use Luany\Database\Model;

class User extends Model
{
    protected string $table = 'users';

    protected bool $timestamps = true;

    /** @var array<int, string> */
    protected array $fillable = ['name', 'email', 'password'];

    /** @var array<int, string> */
    protected array $hidden = ['password'];

    /** @var array<string, string> */
    protected array $casts = ['email_verified_at' => 'datetime'];

    public function hasVerifiedEmail(): bool
    {
        return $this->email_verified_at !== null;
    }
}

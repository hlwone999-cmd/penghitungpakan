<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use Auditable, HasFactory, HasRoles, Notifiable;

    protected $fillable = ['name', 'email', 'institusi', 'password', 'aktif'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'aktif' => 'boolean',
        ];
    }

    public function formulasi(): HasMany
    {
        return $this->hasMany(Formulasi::class);
    }

    public function peranLabel(): string
    {
        return $this->getRoleNames()->map(fn ($r) => ucfirst($r))->implode(', ') ?: '-';
    }

    public function auditLabel(): string
    {
        return 'Pengguna "'.$this->email.'"';
    }
}

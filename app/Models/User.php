<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Str;

class User extends Authenticatable implements FilamentUser
{
    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'id', 'name', 'email', 'password', 'role', 'store_id', 'branch_id',
    ];

    protected $hidden = ['password'];

    // Tabel users kita tidak punya kolom remember_token
    public function getRememberTokenName(): ?string
    {
        return null;
    }


    protected static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            if (empty($model->id)) {
                $model->id = Str::ulid()->toBase32();
            }
        });
    }

    public function store()
    {
        return $this->belongsTo(Store::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function sales()
    {
        return $this->hasMany(Sale::class, 'cashier_id');
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return in_array($this->role, ['SUPERADMIN', 'ADMIN', 'KASIR', 'CEKHARGA']);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'SUPERADMIN';
    }

    public function isAdmin(): bool
    {
        return $this->role === 'ADMIN';
    }

    public function isKasir(): bool
    {
        return $this->role === 'KASIR';
    }

    public function isCekHarga(): bool
    {
        return $this->role === 'CEKHARGA';
    }
}

<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use App\Models\Ventas\RutaVenta;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasRoles, Notifiable;

    protected $guarded = [];

    protected $casts = [
        'menu_permissions' => 'array',
        'force_password_change' => 'boolean',
        'password_changed_at' => 'datetime',
    ];

    protected $hidden = ['password', 'remember_token'];

    public function getDisplayNameAttribute(): string
    {
        $full = trim((string) ($this->first_name . ' ' . $this->last_name));
        return $full !== '' ? $full : (string) $this->name;
    }

    public function rutaVentaAsignada(): HasOne
    {
        return $this->hasOne(RutaVenta::class, 'vendedor_id');
    }
}

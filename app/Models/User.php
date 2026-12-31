<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->isAdmin() || $this->isKetua() || $this->isProcurement() || $this->isGudang();
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isKetua(): bool
    {
        return $this->role === 'ketua';
    }

    public function isProcurement(): bool
    {
        return $this->role === 'procurement';
    }

    public function isGudang(): bool
    {
        return $this->role === 'gudang';
    }

    public function dispatchedDeliveryOrders(): HasMany
    {
        return $this->hasMany(DeliveryOrderOut::class, 'dispatcher_user_id');
    }

    public function receivedReturns(): HasMany
    {
        return $this->hasMany(DeliveryOrderReturn::class, 'receiver_user_id');
    }

    public function warehouseTransfers(): HasMany
    {
        return $this->hasMany(WarehouseTransfer::class);
    }
}

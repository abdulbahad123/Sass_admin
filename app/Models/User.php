<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'avatar',
        'password',
        'role',
        'designation',
        'agency_id',
        'product_id',
        'status',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
        ];
    }

    public function agency()
    {
        return $this->belongsTo(Agency::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function roles()
    {
        return $this->belongsToMany(Role::class);
    }

    public function tickets()
    {
        return $this->hasMany(Ticket::class);
    }

    public function assignedTickets()
    {
        return $this->hasMany(Ticket::class, 'assigned_to');
    }

    public function activeAssignedTicketsCount(): int
    {
        return $this->assignedTickets()->whereIn('status', ['open', 'in_progress', 'pending_reply'])->count();
    }

    public function hasRole($role)
    {
        return $this->roles()->where('slug', $role)->exists();
    }

    public function hasPermission($permission)
    {
        if ($this->id === 1 || $this->isSuperAdmin() || $this->email === 'admin@platform.com') {
            return true;
        }

        if ($this->roles()->count() === 0) {
            return !$this->isTeamMember();
        }

        if (is_array($permission)) {
            return $this->roles()->whereHas('permissions', function ($query) use ($permission) {
                $query->whereIn('slug', $permission);
            })->exists();
        }

        return $this->roles()->whereHas('permissions', function ($query) use ($permission) {
            $query->where('slug', $permission);
        })->exists();
    }

    public function canAccessMenu($permissions): bool
    {
        if ($this->id === 1 || $this->isSuperAdmin() || $this->email === 'admin@platform.com') {
            return true;
        }

        if ($this->roles()->count() === 0) {
            return !$this->isTeamMember();
        }

        if (is_string($permissions)) {
            $permissions = [$permissions];
        }

        return $this->roles()->whereHas('permissions', function ($query) use ($permissions) {
            $query->whereIn('slug', $permissions);
        })->exists();
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    public function isMasterAgency(): bool
    {
        return $this->role === 'master_agency';
    }

    public function isWhiteLabelAgency(): bool
    {
        return $this->role === 'white_label_agency';
    }

    public function isClient(): bool
    {
        return $this->role === 'client';
    }

    public function isTeamMember(): bool
    {
        return $this->role === 'team_member';
    }
}

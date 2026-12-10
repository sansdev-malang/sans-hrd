<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'photo', 'password', 'role', 'central_employee_id', 'linked_school_unit_id', 'linked_employee_id'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const LEADERSHIP_ROLES = ['pimpinan', 'kepala_sekolah', 'waka', 'manajemen'];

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

    public function centralEmployee()
    {
        return $this->belongsTo(CentralEmployee::class);
    }

    public function linkedSchoolUnit()
    {
        return $this->belongsTo(SchoolUnit::class, 'linked_school_unit_id');
    }

    // Helper untuk cek role
    public function hasRole(string $role): bool
    {
        return $this->role === $role;
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    public function isHrd(): bool
    {
        return $this->role === 'hrd';
    }

    public function isLeadership(): bool
    {
        return in_array($this->role, self::LEADERSHIP_ROLES, true);
    }

    public function isTopPimpinan(): bool
    {
        return $this->role === 'pimpinan';
    }

    /**
     * Only Super Admin and HRD Admin may update account email credentials.
     */
    public function canEditAccountEmail(): bool
    {
        return in_array($this->role, ['super_admin', 'superadmin', 'hrd'], true);
    }
}

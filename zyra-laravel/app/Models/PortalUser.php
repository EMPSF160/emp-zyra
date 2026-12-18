<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PortalUser extends Model
{
    protected $table = 'zyra_users';

    protected $fillable = [
        'role',
        'username',
        'password_plain',
        'full_name',
        'employee_id',
        'created_by',
    ];

    public function isMd(): bool
    {
        return $this->role === 'MD';
    }

    public function isHr(): bool
    {
        return $this->role === 'HR';
    }

    public function isEmployee(): bool
    {
        return $this->role === 'EMPLOYEE';
    }
}

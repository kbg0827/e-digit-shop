<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

final class AdminUser extends Authenticatable
{
    protected $table = 'admin_users';

    public $timestamps = false;

    protected $guarded = [];

    protected $hidden = ['password_hash'];

    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }
}

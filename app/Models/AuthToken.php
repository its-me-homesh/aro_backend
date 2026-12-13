<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuthToken extends Model
{
    protected $fillable = [
        'user_id',
        'token',
        'bitrix_id',
        'ip_address',
        'coming_from',
        'is_active',
        'expires_at',
    ];
}

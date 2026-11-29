<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RememberToken extends Model
{
    protected $table = 'remember_tokens';

    protected $guarded = [];

    protected $casts = [
        'expires_at' => 'datetime',
    ];
}

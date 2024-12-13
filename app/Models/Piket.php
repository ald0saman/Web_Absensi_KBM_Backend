<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Piket extends Model
{
    protected $fillable = [
        "id",
        "hari",
        "users_id",
        "level",
        "created_at",
        "updated_at",
    ];
}

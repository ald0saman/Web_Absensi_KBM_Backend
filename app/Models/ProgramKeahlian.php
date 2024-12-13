<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProgramKeahlian extends Model
{
    protected $fillable = [
        "id",
        "name",
        "alias",
        "users_id",
        "created_at",
        "updated_at",
    ];
}

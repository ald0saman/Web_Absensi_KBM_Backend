<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Kelas extends Model
{
    protected $fillable = [
        "id",
        "kelas",
        "program_keahlians_id",
        "nomor",
        "users_id",
        "created_at",
        "updated_at",
    ];
}

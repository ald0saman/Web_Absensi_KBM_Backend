<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Siswa extends Model
{
    protected $fillable = [
        "id",
        "kelas_id",
        "nama",
        "created_at",
        "updated_at",
    ];
}

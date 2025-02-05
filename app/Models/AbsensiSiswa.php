<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AbsensiSiswa extends Model
{
    protected $fillable = [
        "id",
        "hari_tanggal",
        "kelas_id",
        "jam_pembelajaran",
        "siswas_id",
        "keterangan",
        "foto_kegiatan",
        "created_by",
        "updated_by",
        "created_at",
        "updated_at",
    ];
}

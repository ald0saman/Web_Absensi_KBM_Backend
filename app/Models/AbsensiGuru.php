<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AbsensiGuru extends Model
{
    protected $fillable = [
        "id",
        "hari_tanggal",
        "kelas_id",
        "jam_pembelajaran",
        "mata_pelajaran",
        "guru_pengajar_id",
        "keterangan",
        "foto_kegiatan",
        "created_by",
        "updated_by",
        "created_at",
        "updated_at",
    ];
}

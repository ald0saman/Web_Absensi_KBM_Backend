<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('absensi_gurus', function (Blueprint $table) {
            $table->id();
            $table->date("hari_tanggal");
            $table->integer("kelas_id");
            $table->integer("jam_pembelajaran");
            $table->string("mata_pelajaran");
            $table->integer("guru_pengajar_id");
            $table->enum("keterangan", ["Masuk", "Tidak masuk"]);
            $table->string("foto_kegiatan");
            $table->integer("created_by");
            $table->integer("updated_by");
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('absensi_gurus');
    }
};

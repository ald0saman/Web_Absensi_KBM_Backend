<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\UserController;
use App\Http\Controllers\KelasController;
use App\Http\Controllers\SiswaController;
use App\Http\Controllers\AbsensiGuruController;
use App\Http\Controllers\AbsensiSiswaController;
use App\Http\Controllers\PiketController;
use App\Http\Controllers\ProgramKeahlianController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::get("/user/index/", [UserController::class, "index"])->middleware('auth:sanctum');
Route::get("/user/show/", [UserController::class, "show"])->middleware('auth:sanctum');
Route::post("/user/update/{id}", [UserController::class, "update"])->middleware('auth:sanctum');
Route::delete("/user/destroy/{id}", [UserController::class, "destroy"])->middleware('auth:sanctum');
Route::post("/user/sign_up", [UserController::class, "signUp"])->middleware('auth:sanctum');
Route::post("/user/sign_in", [UserController::class, "signIn"]);
Route::post("/user/sign_out", [UserController::class, "signOut"])->middleware('auth:sanctum');

Route::get("/kelas/index/", [KelasController::class, "index"])->middleware('auth:sanctum');
Route::post("/kelas/store", [KelasController::class, "store"])->middleware('auth:sanctum');
Route::get("/kelas/show/{id}", [KelasController::class, "show"])->middleware('auth:sanctum');
Route::post("/kelas/update/{id}", [KelasController::class, "update"])->middleware('auth:sanctum');
Route::delete("/kelas/destroy/{id}", [KelasController::class, "destroy"])->middleware('auth:sanctum');

Route::get("/siswa/index", [SiswaController::class, "index"])->middleware('auth:sanctum');
Route::post("/siswa/store", [SiswaController::class, "store"])->middleware('auth:sanctum');
Route::get("/siswa/show", [SiswaController::class, "show"])->middleware('auth:sanctum');
Route::post("/siswa/update/{id}", [SiswaController::class, "update"])->middleware('auth:sanctum');
Route::delete("/siswa/destroy/{id}", [SiswaController::class, "destroy"])->middleware('auth:sanctum');

Route::get("/absensi/guru/index/{hari_tanggal}/{kelas_id}", [AbsensiGuruController::class, "index"])->middleware('auth:sanctum');
Route::post("/absensi/guru/store", [AbsensiGuruController::class, "store"])->middleware('auth:sanctum');
Route::get("/absensi/guru/show/{hari_tanggal}/{kelas_id}", [AbsensiGuruController::class, "show"])->middleware('auth:sanctum');
Route::post("/absensi/guru/update/{id}", [AbsensiGuruController::class, "update"])->middleware('auth:sanctum');
Route::delete("/absensi/guru/destroy/{id}", [AbsensiGuruController::class, "destroy"])->middleware('auth:sanctum');
Route::get("/absensi/guru/leaderboard/{hari_tanggal}", [AbsensiGuruController::class, "leaderboard"])->middleware('auth:sanctum');
Route::get("/absensi/guru/download/{start_tanggal}/{end_tanggal}/{kelas_id}", [AbsensiGuruController::class, "download"])->middleware('auth:sanctum');

Route::get("/absensi/siswa/index/{hari_tanggal}/{kelas_id}", [AbsensiSiswaController::class, "index"])->middleware('auth:sanctum');
Route::post("/absensi/siswa/store", [AbsensiSiswaController:: class, "store"])->middleware('auth:sanctum');
Route::get("/absensi/siswa/show/{hari_tanggal}/{kelas_id}", [AbsensiSiswaController::class, "show"])->middleware('auth:sanctum');
Route::post("/absensi/siswa/update/{hari_tanggal}/{kelas_id}/{jam_pembelajaran}", [AbsensiSiswaController:: class, "update"])->middleware('auth:sanctum');
Route::delete("/absensi/siswa/destroy/{hari_tanggal}/{kelas_id}/{jam_pembelajaran}", [AbsensiSiswaController:: class, "destroy"])->middleware('auth:sanctum');
Route::get("/absensi/siswa/leaderboard/{hari_tanggal}", [AbsensiSiswaController::class, "leaderboard"])->middleware('auth:sanctum');
Route::get("/absensi/siswa/download/{start_tanggal}/{end_tanggal}/{kelas_id}", [AbsensiSiswaController::class, "download"])->middleware('auth:sanctum');

Route::get("/piket/index/", [PiketController::class, "index"])->middleware('auth:sanctum');
Route::post("/piket/store", [PiketController::class, "store"])->middleware('auth:sanctum');
Route::get("/piket/show/{hari}", [PiketController::class, "show"])->middleware('auth:sanctum');
Route::post("/piket/update/{id}", [PiketController::class, "update"])->middleware('auth:sanctum');
Route::delete("/piket/destroy/{id}", [PiketController::class, "destroy"])->middleware('auth:sanctum');

Route::get("/program_keahlian/index/", [ProgramKeahlianController::class, "index"])->middleware('auth:sanctum');
Route::post("/program_keahlian/store", [ProgramKeahlianController::class, "store"])->middleware('auth:sanctum');
Route::get("/program_keahlian/show/{id}", [ProgramKeahlianController::class, "show"])->middleware('auth:sanctum');
Route::post("/program_keahlian/update/{id}", [ProgramKeahlianController::class, "update"])->middleware('auth:sanctum');
Route::delete("/program_keahlian/destroy/{id}", [ProgramKeahlianController::class, "destroy"])->middleware('auth:sanctum');
<?php

use App\Models\User;
use App\Models\ProgramKeahlian;
use App\Models\Kelas;
use App\Models\Piket;
use Carbon\Carbon;

if (!function_exists('isKepalaSekolah')) {
    function isKepalaSekolah($users_id) {
        $user = User::where("id", $users_id)->first();
        if (!$user) return response()->json([
            "statusCode" => 404,
            "message" => "The selected user id is invalid.",
        ], 404);

        if ($user->level === "Kepala Sekolah") return true;
        else return false;
    }
}

if (!function_exists('isKepalaProgramKeahlian')) {
    function isKepalaProgramKeahlian($user_id, $programKeahlian_id) {
        $user = User::where("id", $user_id)->first();
        if (!$user) return response()->json([
            "statusCode" => 404,
            "message" => "The selected user id is invalid.",
        ], 404);

        $programKeahlian = ProgramKeahlian::where("id", $programKeahlian_id)->first();
        if (!$programKeahlian) return response()->json([
            "statusCode" => 404,
            "message" => "The selected program keahlian id is invalid.",
        ], 404);

        if ($user->level === "Kepala Program Keahlian" && $programKeahlian->users_id === $user->id) return true;
        else return false;
    }
}

if (!function_exists('isKepalaProgramKeahlianEx')) {
    function isKepalaProgramKeahlianEx($user_id, $kelas_id) {
        $user = User::where("id", $user_id)->first();
        if (!$user) return response()->json([
            "statusCode" => 404,
            "message" => "The selected user id is invalid.",
        ], 404);

        $kelas = Kelas::where("id", $kelas_id)->first();
        if (!$kelas) return response()->json([
            "statusCode" => 404,
            "message" => "The selected kelas id is invalid.",
        ], 404);

        $programKeahlian = ProgramKeahlian::where("id", $kelas->program_keahlians_id)->first();
        if (!$programKeahlian) return response()->json([
            "statusCode" => 404,
            "message" => "The selected program keahlian id is invalid.",
        ], 404);

        if ($user->level === "Kepala Program Keahlian" && $programKeahlian->users_id === $user->id) return true;
        else return false;
    }
}

if (!function_exists('isWaliKelas')) {
    function isWaliKelas($user_id, $kelas_id) {
        $user = User::where("id", $user_id)->first();
        if (!$user) return response()->json([
            "statusCode" => 404,
            "message" => "The selected user id is invalid.",
        ], 404);

        $kelas = Kelas::where("id", $kelas_id)->first();
        if (!$kelas) return response()->json([
            "statusCode" => 404,
            "message" => "The selected kelas id is invalid.",
        ], 404);

        if ($user->level === "Wali Kelas" && $kelas->users_id === $user->id) return true;
        else return false;
    }
}

if (!function_exists('isPiket')) {
    function isPiket($user_id) {
        $piket = Piket::where("users_id", $user_id)->where("hari", Carbon::today()->translatedFormat('l'))->first();
        return $piket ? true : false;
    }
}
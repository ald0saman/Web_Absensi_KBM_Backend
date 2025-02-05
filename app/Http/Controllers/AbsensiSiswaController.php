<?php

namespace App\Http\Controllers;

use App\Models\AbsensiSiswa;
use App\Models\Kelas;
use App\Models\User;
use App\Models\ProgramKeahlian;
use App\Models\Siswa;
use App\Http\Resources\ResponseResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Validator;

class AbsensiSiswaController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request, $hariTanggalParams, $kelasIDParams)
    {
        // Memeriksa format tanggal yang diberikan
        $checkHariTanggal = Carbon::hasFormat($hariTanggalParams, 'Y-m-d');
        if (!$checkHariTanggal) return response()->json([
            "statusCode" => 422,
            "message" => "The hari tanggal field must be a valid date.",
        ], 422);

        // Mencari kelas berdasarkan id yang diberikan
        $checkKelas = Kelas::where("id", $kelasIDParams)->first();
        if (!$checkKelas) return response()->json([
            "statusCode" => 404,
            "message" => "The selected kelas id is invalid.",
        ], 404);

        $checkKelasData = [
            "id" => $checkKelas->id,
            "kelas" => $checkKelas->kelas,
            "program_keahlians" => ProgramKeahlian::where("id", $checkKelas->program_keahlians_id)->first(),
            "nomor" => $checkKelas->nomor,
            "nama" => $checkKelas->kelas . " " . ProgramKeahlian::where("id", $checkKelas->program_keahlians_id)->first()->alias . " " . $checkKelas->nomor,
            "users" => User::where("id", $checkKelas->users_id)->first(),
            "created_at" => $checkKelas->created_at,
            "updated_at" => $checkKelas->updated_at,
        ];

        // Mengonversi parameter hari tanggal menjadi objek Carbon
        $date = Carbon::parse($hariTanggalParams);
    
        // Menentukan tanggal awal (Senin) dari minggu yang sama
        $startOfWeek = $date->startOfWeek(Carbon::MONDAY)->toDateString();
        
        // Menentukan tanggal akhir (Jumat) dari minggu yang sama
        $endOfWeek = $date->startOfWeek(Carbon::MONDAY)->addDays(4)->toDateString();
    
        // Mengambil absensi berdasarkan rentang tanggal, kelas dan mengurutkannya berdasarkan jam pembelajaran
        $absensiSiswa = AbsensiSiswa::whereBetween("hari_tanggal", [$startOfWeek, $endOfWeek])->where("kelas_id", $checkKelas->id)->orderBy("jam_pembelajaran")->get();
    
        // Membentuk array data absensi
        $absensiSiswaData = $absensiSiswa->map(function ($key) use ($checkKelasData) {
            return [
                "id" => $key->id,
                "hari_tanggal" => $key->hari_tanggal,
                "kelas" => $checkKelasData,
                "jam_pembelajaran" => $key->jam_pembelajaran,
                "siswas" => Siswa::where("id", $key->siswas_id)->first(),
                "keterangan" => $key->keterangan,
                "foto_kegiatan" => $key->foto_kegiatan,
                "created_by" => User::where("id", $key->created_by)->first(),
                "updated_by" => User::where("id", $key->updated_by)->first(),
                "created_at" => $key->created_at,
                "updated_at" => $key->updated_at,
            ];
        });

        // Mengonversi data menjadi koleksi Laravel dan memisahkan data absensi berdasarkan hari
        $groupedData = collect($absensiSiswaData)->groupBy(function ($item) {
            return Carbon::parse($item['hari_tanggal'])->translatedFormat("l"); // Mengambil nama hari
        });

        // Group ulang berdasarkan jam pembelajaran dalam setiap hari
        $groupedDataEx = $groupedData->map(function ($items) {
            return collect($items)->groupBy('jam_pembelajaran');
        });

        // Cek apakah data absensi kosong
        if ($groupedDataEx->isEmpty()) return response()->json([
            "statusCode" => 404,
            "message" => "No attendance records found for the week starting '$startOfWeek' and ending '$endOfWeek' in class '" . $checkKelasData["nama"] . "' (ID: '$checkKelas->id')."
        ], 404);
    
        return new ResponseResource(200, "Absensi siswa index successfully.", $groupedDataEx);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        if (!isKepalaSekolah($request->user()->id) && !isWaliKelas($request->user()->id, $request->kelas_id) && !isPiket($request->user()->id)) return response()->json([
            "statusCode" => 403,
            "message" => "Forbidden access.",
        ], 403);
        
        $validator = Validator::make($request->all(), [
            "kelas_id" => "required|integer|exists:kelas,id",
            "jam_pembelajaran" => "required|integer|between:1,10",
            "absensi" => "required|array",
            "absensi.*.siswas_id" => "required|integer|exists:siswas,id",
            "absensi.*.keterangan" => "required|string|in:Hadir,Sakit,Izin,Tanpa kabar",
            "foto_kegiatan" => "required|image|mimes:jpeg,jpg,png|max:2048",
        ]);

        if ($validator->fails()) return response()->json([
            "statusCode" => 422,
            "message" => "Invalid field.",
            "errors" => $validator->errors(),
        ], 422);

        // Mencari kelas berdasarkan id yang diberikan
        $checkKelas = Kelas::where("id", $request->kelas_id)->first();
        if (!$checkKelas) return response()->json([
            "statusCode" => 404,
            "message" => "The selected kelas id is invalid.",
        ], 404);

        $checkKelasData = [
            "id" => $checkKelas->id,
            "kelas" => $checkKelas->kelas,
            "program_keahlians" => ProgramKeahlian::where("id", $checkKelas->program_keahlians_id)->first(),
            "nomor" => $checkKelas->nomor,
            "nama" => $checkKelas->kelas . " " . ProgramKeahlian::where("id", $checkKelas->program_keahlians_id)->first()->alias . " " . $checkKelas->nomor,
            "users" => User::where("id", $checkKelas->users_id)->first(),
            "created_at" => $checkKelas->created_at,
            "updated_at" => $checkKelas->updated_at,
        ];

        $hari_tanggal = Carbon::today();
        $hari_tanggal = $hari_tanggal->format('Y-m-d');
        
        // Cek apakah absensi untuk hari, kelas, dan jam pembelajaran sudah ada
        $checkAbsensi = AbsensiSiswa::where("hari_tanggal", $hari_tanggal)->where("kelas_id", $request->kelas_id)->where("jam_pembelajaran", $request->jam_pembelajaran)->first();
        // Jika sudah ada, kembalikan respons error
        if ($checkAbsensi) return response()->json([
            "statusCode" => 409,
            "message" => "Attendance for class '" . $checkKelasData["nama"] . "' (ID: '$request->kelas_id') on date '$hari_tanggal' during teaching hour '$request->jam_pembelajaran' has already been recorded."
        ], 409);

        if ($request->hasFile("foto_kegiatan")) {
            $file = $request->file("foto_kegiatan");
            $extension = $file->getClientOriginalExtension();
            @$fileName = date("Ymd") . "_" . uniqid() . "." . $extension;
            $file->storeAs("activity-photos/absensi-siswa", $fileName, "public");
        }

        $absensiSiswaResponse = [];

        foreach ($request->absensi as $key) {
            $absensiSiswa = AbsensiSiswa::create([
                "hari_tanggal" => $hari_tanggal,
                "kelas_id" => $request->kelas_id,
                "jam_pembelajaran" => $request->jam_pembelajaran,
                "siswas_id" => $key["siswas_id"],
                "keterangan" => $key["keterangan"],
                "foto_kegiatan" => $fileName,
                "created_by" => $request->user()->id,
                "updated_by" => $request->user()->id,
            ]);

            $absensiSiswaData = [
                "id" => $absensiSiswa->id,
                "hari_tanggal" => $absensiSiswa->hari_tanggal,
                "kelas_id" => $absensiSiswa->kelas_id,
                "jam_pembelajaran" => $absensiSiswa->jam_pembelajaran,
                "siswas" => Siswa::where("id", $absensiSiswa->siswas_id)->first(),
                "keterangan" => $absensiSiswa->keterangan,
                "foto_kegiatan" => $absensiSiswa->foto_kegiatan,
                "created_by" => User::where("id", $absensiSiswa->created_by)->first(),
                "updated_by" => User::where("id", $absensiSiswa->updated_by)->first(),
                "created_at" => $absensiSiswa->created_at,
                "updated_at" => $absensiSiswa->updated_at
            ];

            array_push($absensiSiswaResponse, $absensiSiswaData);
        }

        return new ResponseResource(201, "Absensi siswa successfully created.", $absensiSiswaResponse);
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, AbsensiSiswa $absensiSiswa, $hariTanggalParams, $kelasIDParams)
    {
        // Memeriksa format tanggal yang diberikan
        $checkHariTanggal = Carbon::hasFormat($hariTanggalParams, 'Y-m-d');
        if (!$checkHariTanggal) return response()->json([
            "statusCode" => 422,
            "message" => "The hari tanggal field must be a valid date.",
        ], 422);

        // Mencari kelas berdasarkan id yang diberikan
        $checkKelas = Kelas::where("id", $kelasIDParams)->first();
        if (!$checkKelas) return response()->json([
            "statusCode" => 404,
            "message" => "The selected kelas id is invalid.",
        ], 404);

        $checkKelasData = [
            "id" => $checkKelas->id,
            "kelas" => $checkKelas->kelas,
            "program_keahlians" => ProgramKeahlian::where("id", $checkKelas->program_keahlians_id)->first(),
            "nomor" => $checkKelas->nomor,
            "nama" => $checkKelas->kelas . " " . ProgramKeahlian::where("id", $checkKelas->program_keahlians_id)->first()->alias . " " . $checkKelas->nomor,
            "users" => User::where("id", $checkKelas->users_id)->first(),
            "created_at" => $checkKelas->created_at,
            "updated_at" => $checkKelas->updated_at,
        ];

        // Mengambil absensi berdasarkan tanggal, kelas dan mengurutkannya berdasarkan jam pembelajaran
        $absensiSiswa = AbsensiSiswa::where("hari_tanggal", $hariTanggalParams)->where("kelas_id", $checkKelas->id)->orderBy("jam_pembelajaran")->get();
        // Cek apakah data absensi kosong
        if ($absensiSiswa->isEmpty()) return response()->json([
            "statusCode" => 404,
            "message" => "No attendance records found for the student on date '$hariTanggalParams' in class '" . $checkKelasData["nama"] . "' (ID: '$checkKelas->id')."
        ], 404);

        // Membentuk array data absensi
        $absensiSiswaData = $absensiSiswa->map(function ($key) use ($checkKelasData) {
            return [
                "id" => $key->id,
                "hari_tanggal" => $key->hari_tanggal,
                "kelas" => $checkKelasData,
                "jam_pembelajaran" => $key->jam_pembelajaran,
                "siswas" => Siswa::where("id", $key->siswas_id)->first(),
                "keterangan" => $key->keterangan,
                "foto_kegiatan" => $key->foto_kegiatan,
                "created_by" => User::where("id", $key->created_by)->first(),
                "updated_by" => User::where("id", $key->updated_by)->first(),
                "created_at" => $key->created_at,
                "updated_at" => $key->updated_at,
            ];
        });

        // Mengelompokkan data absensi berdasarkan jam pembelajaran
        $groupedData = $absensiSiswaData->groupBy('jam_pembelajaran');
    
        return new ResponseResource(200, "Absensi siswa show successfully.", $groupedData);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(AbsensiSiswa $absensiSiswa)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, AbsensiSiswa $absensiSiswa, $hariTanggalParams, $kelasIDParams, $jamPembelajaranParams)
    {
        if (!isKepalaSekolah($request->user()->id) && !isWaliKelas($request->user()->id, $request->kelas_id) && !isPiket($request->user()->id)) return response()->json([
            "statusCode" => 403,
            "message" => "Forbidden access.",
        ], 403);

        // Memeriksa format tanggal yang diberikan
        $checkHariTanggal = Carbon::hasFormat($hariTanggalParams, 'Y-m-d');
        if (!$checkHariTanggal) return response()->json([
            "statusCode" => 422,
            "message" => "The hari tanggal field must be a valid date.",
        ], 422);

        // Mencari kelas berdasarkan id yang diberikan
        $checkKelas = Kelas::where("id", $kelasIDParams)->first();
        if (!$checkKelas) return response()->json([
            "statusCode" => 404,
            "message" => "The selected kelas id is invalid.",
        ], 404);

        $checkKelasData = [
            "id" => $checkKelas->id,
            "kelas" => $checkKelas->kelas,
            "program_keahlians" => ProgramKeahlian::where("id", $checkKelas->program_keahlians_id)->first(),
            "nomor" => $checkKelas->nomor,
            "nama" => $checkKelas->kelas . " " . ProgramKeahlian::where("id", $checkKelas->program_keahlians_id)->first()->alias . " " . $checkKelas->nomor,
            "users" => User::where("id", $checkKelas->users_id)->first(),
            "created_at" => $checkKelas->created_at,
            "updated_at" => $checkKelas->updated_at,
        ];

        $validator = Validator::make($request->all(), [
            "absensi" => "nullable|array",
            "absensi.*.siswas_id" => "required|integer|exists:siswas,id",
            "absensi.*.keterangan" => "required|string|in:Hadir,Sakit,Izin,Tanpa kabar",
            "foto_kegiatan" => "nullable|image|mimes:jpeg,jpg,png|max:2048",
        ]);

        if ($validator->fails()) return response()->json([
            "statusCode" => 422,
            "message" => "Invalid field.",
            "errors" => $validator->errors(),
        ], 422);

        // Mengambil absensi berdasarkan tanggal, kelas dan mengurutkannya berdasarkan jam pembelajaran
        $absensiSiswa = AbsensiSiswa::where("hari_tanggal", $hariTanggalParams)->where("kelas_id", $kelasIDParams)->where("jam_pembelajaran", $jamPembelajaranParams)->get();
        // Cek apakah data absensi kosong
        if ($absensiSiswa->isEmpty()) return response()->json([
            "statusCode" => 404,
            "message" => "No attendance records found for class '" . $checkKelasData["nama"] . "' (ID: '$checkKelas->id') on date '$hariTanggalParams' during teaching hour '$request->jam_pembelajaran'."
        ], 404);

        if ($request->hasFile("foto_kegiatan")) {
            $file = $request->file("foto_kegiatan");
            $extension = $file->getClientOriginalExtension();
            @$fileName = date("Ymd") . "_" . uniqid() . "." . $extension;
            $file->storeAs("activity-photos/absensi-siswa", $fileName, "public");

            $absensiSiswa->update(["foto_kegiatan" => $fileName]);
        }

        foreach ($request->absensi as $key) {
            $absensiSiswa = AbsensiSiswa::where("hari_tanggal", $hariTanggalParams)->where("kelas_id", $kelasIDParams)->where("jam_pembelajaran", $jamPembelajaranParams)->where("siswas_id", $key["siswas_id"])->first();
            if (!$absensiSiswa) return response()->json([
                "statusCode" => 404,
                "message" => "No attendance record found for student with ID '" . $key["siswas_id"] . "'.",
            ], 404);

            $absensiSiswa->update(["keterangan" => $key["keterangan"]]);
        }

        $absensiSiswa->update(["updated_by" => $request->user()->id]);

        // Mengambil absensi berdasarkan tanggal, kelas dan mengurutkannya berdasarkan jam pembelajaran
        $absensiSiswa = AbsensiSiswa::where("hari_tanggal", $hariTanggalParams)->where("kelas_id", $kelasIDParams)->where("jam_pembelajaran", $jamPembelajaranParams)->get();

        // Membentuk array data absensi
        $absensiSiswaData = $absensiSiswa->map(function ($key) use ($checkKelasData) {
            return [
                "id" => $key->id,
                "hari_tanggal" => $key->hari_tanggal,
                "kelas" => $checkKelasData,
                "jam_pembelajaran" => $key->jam_pembelajaran,
                "siswas" => Siswa::where("id", $key->siswas_id)->first(),
                "keterangan" => $key->keterangan,
                "foto_kegiatan" => $key->foto_kegiatan,
                "created_by" => User::where("id", $key->created_by)->first(),
                "updated_by" => User::where("id", $key->updated_by)->first(),
                "created_at" => $key->created_at,
                "updated_at" => $key->updated_at,
            ];
        });

        return new ResponseResource(200, "Absensi siswa successfully updated.", $absensiSiswaData);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, AbsensiSiswa $absensiSiswa, $hariTanggalParams, $kelasIDParams, $jamPembelajaranParams)
    {
        if (!isKepalaSekolah($request->user()->id) && !isWaliKelas($request->user()->id, $request->kelas_id) && !isPiket($request->user()->id)) return response()->json([
            "statusCode" => 403,
            "message" => "Forbidden access.",
        ], 403);

        // Memeriksa format tanggal yang diberikan
        $checkHariTanggal = Carbon::hasFormat($hariTanggalParams, 'Y-m-d');
        if (!$checkHariTanggal) return response()->json([
            "statusCode" => 422,
            "message" => "The hari tanggal field must be a valid date.",
        ], 422);

        // Mencari kelas berdasarkan id yang diberikan
        $checkKelas = Kelas::where("id", $kelasIDParams)->first();
        if (!$checkKelas) return response()->json([
            "statusCode" => 404,
            "message" => "The selected kelas id is invalid.",
        ], 404);

        $checkKelasData = [
            "id" => $checkKelas->id,
            "kelas" => $checkKelas->kelas,
            "program_keahlians" => ProgramKeahlian::where("id", $checkKelas->program_keahlians_id)->first(),
            "nomor" => $checkKelas->nomor,
            "nama" => $checkKelas->kelas . " " . ProgramKeahlian::where("id", $checkKelas->program_keahlians_id)->first()->alias . " " . $checkKelas->nomor,
            "users" => User::where("id", $checkKelas->users_id)->first(),
            "created_at" => $checkKelas->created_at,
            "updated_at" => $checkKelas->updated_at,
        ];

        // Mengambil absensi berdasarkan tanggal, kelas dan mengurutkannya berdasarkan jam pembelajaran
        $absensiSiswa = AbsensiSiswa::where("hari_tanggal", $hariTanggalParams)->where("kelas_id", $kelasIDParams)->where("jam_pembelajaran", $jamPembelajaranParams)->get();
        // Cek apakah data absensi kosong
        if ($absensiSiswa->isEmpty()) return response()->json([
            "statusCode" => 404,
            "message" => "No attendance records found for class '" . $checkKelasData["nama"] . "' (ID: '$checkKelas->id') on date '$hariTanggalParams' during teaching hour '$request->jam_pembelajaran'."
        ], 404);

        foreach ($absensiSiswa as $key) $key->delete();

        return new ResponseResource(200, "Absensi siswa successfully deleted.");
    }

    public function leaderboard(Request $request, $hariTanggalParams) 
    {
        // Memeriksa format tanggal yang diberikan
        $checkHariTanggal = Carbon::hasFormat($hariTanggalParams, 'Y-m-d');
        if (!$checkHariTanggal) return response()->json([
            "statusCode" => 422,
            "message" => "The hari tanggal field must be a valid date.",
        ], 422);

        // Mengonversi parameter hari tanggal menjadi objek Carbon
        $date = Carbon::parse($hariTanggalParams);
    
        // Menentukan tanggal awal (Senin) dari minggu yang sama
        $startOfWeek = $date->startOfWeek(Carbon::MONDAY)->toDateString();
        
        // Menentukan tanggal akhir (Jumat) dari minggu yang sama
        $endOfWeek = $date->startOfWeek(Carbon::MONDAY)->addDays(4)->toDateString();

        $leaderboard = DB::table('absensi_siswas')
            ->join('siswas', 'absensi_siswas.siswas_id', '=', 'siswas.id')
            ->select(
                'siswas.id as siswas_id',
                'siswas.nama as siswas_nama',
                DB::raw("SUM(CASE WHEN absensi_siswas.keterangan = 'Hadir' THEN 1 ELSE 0 END) as keterangan_hadir"),
                DB::raw("SUM(CASE WHEN absensi_siswas.keterangan = 'Sakit' THEN 1 ELSE 0 END) as keterangan_sakit"),
                DB::raw("SUM(CASE WHEN absensi_siswas.keterangan = 'Izin' THEN 1 ELSE 0 END) as keterangan_izin"),
                DB::raw("SUM(CASE WHEN absensi_siswas.keterangan = 'Tanpa kabar' THEN 1 ELSE 0 END) as keterangan_tanpa_kabar")
            )
            ->whereBetween('absensi_siswas.hari_tanggal', [$startOfWeek, $endOfWeek])
            ->groupBy('siswas.id', 'siswas.nama')
            ->orderByDesc('keterangan_hadir')
            ->orderBy('keterangan_tanpa_kabar')
            ->orderBy('keterangan_izin')
            ->orderBy('keterangan_sakit')
            ->limit(10)
            ->get();
    
        return new ResponseResource(200, "Absensi siswa leaderboard successfully.", $leaderboard);
    }

    public function download(Request $request, $startTanggalParams, $endTanggalParams, $kelasIDParams)
    {
        if (!isKepalaSekolah($request->user()->id) && !isWaliKelas($request->user()->id, $kelasIDParams)) return response()->json([
            "statusCode" => 403,
            "message" => "Forbidden access.",
        ], 403);

        // Memeriksa format tanggal yang diberikan
        $checkStartTanggal = Carbon::hasFormat($startTanggalParams, 'Y-m-d');
        if (!$checkStartTanggal) return response()->json([
            "statusCode" => 422,
            "message" => "The start date field must be a valid date.",
        ], 422);

        // Memeriksa format tanggal yang diberikan
        $checkEndTanggal = Carbon::hasFormat($endTanggalParams, 'Y-m-d');
        if (!$checkEndTanggal) return response()->json([
            "statusCode" => 422,
            "message" => "The end date field must be a valid date.",
        ], 422);

        // Mencari kelas berdasarkan id yang diberikan
        $checkKelas = Kelas::where("id", $kelasIDParams)->first();
        if (!$checkKelas) return response()->json([
            "statusCode" => 404,
            "message" => "The selected kelas id is invalid.",
        ], 404);

        $checkKelasData = [
            "id" => $checkKelas->id,
            "kelas" => $checkKelas->kelas,
            "program_keahlians" => ProgramKeahlian::where("id", $checkKelas->program_keahlians_id)->first(),
            "nomor" => $checkKelas->nomor,
            "nama" => $checkKelas->kelas . " " . ProgramKeahlian::where("id", $checkKelas->program_keahlians_id)->first()->alias . " " . $checkKelas->nomor,
            "users" => User::where("id", $checkKelas->users_id)->first(),
            "created_at" => $checkKelas->created_at,
            "updated_at" => $checkKelas->updated_at,
        ];

        $startDate = Carbon::createFromFormat('Y-m-d', $startTanggalParams)->startOfDay();
        $endDate = Carbon::createFromFormat('Y-m-d', $endTanggalParams)->startOfDay();

        $absensiSiswa = AbsensiSiswa::where("kelas_id", $kelasIDParams)->whereBetween("hari_tanggal", [$startDate, $endDate])->orderBy("hari_tanggal", "asc")->orderBy("jam_pembelajaran", "asc")->get();
        // Membentuk array data absensi
        $absensiSiswaData = $absensiSiswa->map(function ($key) use ($checkKelasData) {
            return [
                "id" => $key->id,
                "hari_tanggal" => $key->hari_tanggal,
                "kelas" => $checkKelasData,
                "jam_pembelajaran" => $key->jam_pembelajaran,
                "siswas" => Siswa::where("id", $key->siswas_id)->first(),
                "keterangan" => $key->keterangan,
                "foto_kegiatan" => $key->foto_kegiatan,
                "created_by" => User::where("id", $key->created_by)->first(),
                "updated_by" => User::where("id", $key->updated_by)->first(),
                "created_at" => $key->created_at,
                "updated_at" => $key->updated_at,
            ];
        });

        // Mengonversi data menjadi koleksi Laravel dan memisahkan data absensi berdasarkan hari
        $groupedData = collect($absensiSiswaData)->groupBy(function ($item) {
            return Carbon::parse($item['hari_tanggal'])->translatedFormat("l, d F Y"); // Mengambil nama hari
        });

        // Group ulang berdasarkan jam pembelajaran dalam setiap hari
        $groupedDataEx = $groupedData->map(function ($items) {
            return collect($items)->groupBy('jam_pembelajaran');
        });

        // Cek apakah data absensi kosong
        if ($groupedDataEx->isEmpty()) return response()->json([
            "statusCode" => 404,
            "message" => "No attendance records found for the date starting '" . $startDate->translatedFormat("d-m-Y") . "' and ending '" . $endDate->translatedFormat("d-m-Y") . "' in class '" . $checkKelasData["nama"] . "' (ID: '" . $checkKelasData["id"] . "')."
        ], 404);

        $pdf = Pdf::loadView('absensi.siswa.download', ['kelasData' => $checkKelasData, 'startDate' => $startDate->translatedFormat("l, d F Y"), 'endDate' => $endDate->translatedFormat("l, d F Y"), 'groupedData' => $groupedDataEx]);
        // $pdf->setPaper('a4', 'landscape');
        $fileName = $checkKelasData['nama'] . ' ' . '(' . $startDate->translatedFormat("d-m-Y") . ' - ' . $endDate->translatedFormat("d-m-Y") . ')' . ' ' . uniqid() . '.pdf';

        $file = $pdf->download()->getOriginalContent();
        Storage::disk('public')->put('download/absensi-siswa/' . $fileName, $file);

        return new ResponseResource(200, "Absensi siswa download successfully.", null, $fileName);
        
        // return $pdf->download($checkKelasData['nama'] . ' ' . '(' . $startDate->translatedFormat("d-m-Y") . ' - ' . $endDate->translatedFormat("d-m-Y") . ')' . '.pdf');
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\AbsensiGuru;
use App\Models\Kelas;
use App\Models\User;
use App\Models\ProgramKeahlian;
use App\Http\Resources\ResponseResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Validator;

class AbsensiGuruController extends Controller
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
        $absensiGuru = AbsensiGuru::whereBetween("hari_tanggal", [$startOfWeek, $endOfWeek])->where("kelas_id", $checkKelas->id)->orderBy("jam_pembelajaran")->get();
    
        // Membentuk array data absensi
        $absensiGuruData = $absensiGuru->map(function ($key) use ($checkKelasData) {
            return [
                "id" => $key->id,
                "hari_tanggal" => $key->hari_tanggal,
                "kelas" => $checkKelasData,
                "jam_pembelajaran" => $key->jam_pembelajaran,
                "mata_pelajaran" => $key->mata_pelajaran,
                "guru_pengajar" => User::where("id", $key->guru_pengajar_id)->first(),
                "keterangan" => $key->keterangan,
                "foto_kegiatan" => $key->foto_kegiatan,
                "created_by" => User::where("id", $key->created_by)->first(),
                "updated_by" => User::where("id", $key->updated_by)->first(),
                "created_at" => $key->created_at,
                "updated_at" => $key->updated_at,
            ];
        });

        // Mengonversi data menjadi koleksi Laravel dan memisahkan data absensi berdasarkan hari
        $groupedData = collect($absensiGuruData)->groupBy(function ($item) {
            return Carbon::parse($item['hari_tanggal'])->translatedFormat("l"); // Mengambil nama hari
        });

        // Cek apakah data absensi kosong
        if ($groupedData->isEmpty()) return response()->json([
            "statusCode" => 404,
            "message" => "No attendance records found for the week starting '$startOfWeek' and ending '$endOfWeek' in class '" . $checkKelasData["nama"] . "' (ID: '$checkKelas->id')."
        ], 404);
    
        return new ResponseResource(200, "Absensi guru index successfully.", $groupedData);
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
            "mata_pelajaran" => "required|string|min:3|max:50|regex:/^[a-zA-Z .]+$/",
            "guru_pengajar_id" => "required|integer|exists:users,id",
            "keterangan" => "required|in:Masuk,Tidak masuk",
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
        $checkAbsensi = AbsensiGuru::where("hari_tanggal", $hari_tanggal)->where("kelas_id", $request->kelas_id)->where("jam_pembelajaran", $request->jam_pembelajaran)->first();
        // Jika sudah ada, kembalikan respons error
        if ($checkAbsensi) return response()->json([
            "statusCode" => 409,
            "message" => "Attendance for class '" . $checkKelasData["nama"] . "' (ID: '$request->kelas_id') on date '$hari_tanggal' during teaching hour '$request->jam_pembelajaran' has already been recorded."
        ], 409);

        if ($request->hasFile("foto_kegiatan")) {
            $file = $request->file("foto_kegiatan");
            $extension = $file->getClientOriginalExtension();
            @$fileName = date("Ymd") . "_" . uniqid() . "." . $extension;
            $file->storeAs("activity-photos/absensi-guru", $fileName, "public");
        }

        // Buat entri absensi baru
        $absensiGuru = AbsensiGuru::create([
            "hari_tanggal" => $hari_tanggal,
            "kelas_id" => $request->kelas_id,
            "jam_pembelajaran" => $request->jam_pembelajaran,
            "mata_pelajaran" => $request->mata_pelajaran,
            "guru_pengajar_id" => $request->guru_pengajar_id,
            "keterangan" => $request->keterangan,
            "foto_kegiatan" => $fileName,
            "created_by" => $request->user()->id,
            "updated_by" => $request->user()->id
        ]);

        $absensiGuruData = [
            "id" => $absensiGuru->id,
            "hari_tanggal" => $absensiGuru->hari_tanggal,
            "kelas" => $checkKelasData,
            "jam_pembelajaran" => $absensiGuru->jam_pembelajaran,
            "mata_pelajaran" => $absensiGuru->mata_pelajaran,
            "guru_pengajar" => User::where("id", $absensiGuru->guru_pengajar_id)->first(),
            "keterangan" => $absensiGuru->keterangan,
            "foto_kegiatan" => $absensiGuru->foto_kegiatan,
            "created_by" => User::where("id", $absensiGuru->created_by)->first(),
            "updated_by" => User::where("id", $absensiGuru->updated_by)->first(),
            "created_at" => $absensiGuru->created_at,
            "updated_at" => $absensiGuru->updated_at,
        ];

        return new ResponseResource(201, "Absensi guru successfully created.", $absensiGuruData);
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, AbsensiGuru $absensiGuru, $hariTanggalParams, $kelasIDParams)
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
        $absensiGuru = AbsensiGuru::where("hari_tanggal", $hariTanggalParams)->where("kelas_id", $checkKelas->id)->orderBy("jam_pembelajaran")->get();
        // Cek apakah data absensi kosong
        if ($absensiGuru->isEmpty()) return response()->json([
            "statusCode" => 404,
            "message" => "No attendance records found for the teacher on date '$hariTanggalParams' in class '" . $checkKelasData["nama"] . "' (ID: '$checkKelas->id')."
        ], 404);

        $absensiGuruData = [];

        foreach ($absensiGuru as $key) {
            $data["id"] = $key->id;
            $data["hari_tanggal"] = $key->hari_tanggal;
            $data["kelas"] = $checkKelasData;
            $data["jam_pembelajaran"] = $key->jam_pembelajaran;
            $data["mata_pelajaran"] = $key->mata_pelajaran;
            $data["guru_pengajar"] = User::where("id", $key->guru_pengajar_id)->first();
            $data["keterangan"] = $key->keterangan;
            $data["foto_kegiatan"] = $key->foto_kegiatan;
            $data["created_by"] = User::where("id", $key->created_by)->first();
            $data["updated_by"] = User::where("id", $key->updated_by)->first();
            $data["created_at"] = $key->created_at;
            $data["updated_at"] = $key->updated_at;

            array_push($absensiGuruData, $data);
        }

        return new ResponseResource(200, "Absensi guru show successfully.", $absensiGuruData);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(AbsensiGuru $absensiGuru)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, AbsensiGuru $absensiGuru, $idParams)
    {
        // Mencari record absensi berdasarkan ID yang diberikan
        $absensiGuru = AbsensiGuru::where("id", $idParams)->first();
        if (!$absensiGuru) return response()->json([
            "statusCode" => 404,
            "message" => "No attendance record found for teacher with ID '$idParams'."
        ], 404);

        if (!isKepalaSekolah($request->user()->id) && !isWaliKelas($request->user()->id, $absensiGuru->kelas_id) && !isPiket($request->user()->id)) return response()->json([
            "statusCode" => 403,
            "message" => "Forbidden access.",
        ], 403);

        $validator = Validator::make($request->all(), [
            "jam_pembelajaran" => "nullable|integer|between:1,10",
            "mata_pelajaran" => "nullable|string|min:3|max:50|regex:/^[a-zA-Z .]+$/",
            "guru_pengajar_id" => "nullable|integer|exists:users,id",
            "keterangan" => "nullable|in:Masuk,Tidak masuk",
            "foto_kegiatan" => "nullable|image|mimes:jpeg,jpg,png|max:2048",
        ]);

        if ($validator->fails()) return response()->json([
            "statusCode" => 422,
            "message" => "Invalid field.",
            "errors" => $validator->errors(),
        ], 422);

        // Menyimpan data absensi yang akan diupdate
        $absensiGuruUpdate = [];

        // Memeriksa dan mengisi data jika ada input yang diisi
        if ($request->filled('jam_pembelajaran')) $absensiGuruUpdate["jam_pembelajaran"] = $request->jam_pembelajaran;
        if ($request->filled('mata_pelajaran')) $absensiGuruUpdate["mata_pelajaran"] = $request->mata_pelajaran;
        if ($request->filled('guru_pengajar_id')) $absensiGuruUpdate["guru_pengajar_id"] = $request->guru_pengajar_id;
        if ($request->filled('keterangan')) $absensiGuruUpdate["keterangan"] = $request->keterangan;
        if ($request->hasFile("foto_kegiatan")) {
            $file = $request->file("foto_kegiatan");
            $extension = $file->getClientOriginalExtension();
            $fileName = date("Ymd") . "_" . uniqid() . "." . $extension;
            $file->storeAs("activity-photos/absensi-guru", $fileName, "public");

            $absensiGuruUpdate["foto_kegiatan"] = $fileName;
        }

        $absensiGuruUpdate["updated_by"] = $request->user()->id;

        // Mengupdate record absensi guru dengan data yang baru
        $absensiGuru->update($absensiGuruUpdate);

        $checkKelas = Kelas::where("id", $absensiGuru->kelas_id)->first();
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

        $absensiGuruData = [
            "id" => $absensiGuru->id,
            "hari_tanggal" => $absensiGuru->hari_tanggal,
            "kelas" => $checkKelasData,
            "jam_pembelajaran" => $absensiGuru->jam_pembelajaran,
            "mata_pelajaran" => $absensiGuru->mata_pelajaran,
            "guru_pengajar" => User::where("id", $absensiGuru->guru_pengajar_id)->first(),
            "keterangan" => $absensiGuru->keterangan,
            "foto_kegiatan" => $absensiGuru->foto_kegiatan,
            "created_by" => User::where("id", $absensiGuru->created_by)->first(),
            "updated_by" => User::where("id", $absensiGuru->updated_by)->first(),
            "created_at" => $absensiGuru->created_at,
            "updated_at" => $absensiGuru->updated_at,
        ];

        return new ResponseResource(200, "Absensi guru sucessfully updated.", $absensiGuruData);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, AbsensiGuru $absensiGuru, $idParams)
    {
        // Mencari record absensi berdasarkan ID yang diberikan
        $absensiGuru = AbsensiGuru::where("id", $idParams)->first();
        if (!$absensiGuru) return response()->json([
            "statusCode" => 404,
            "message" => "No attendance record found for teacher with ID '$idParams'."
        ], 404);

        if (!isKepalaSekolah($request->user()->id) && !isWaliKelas($request->user()->id, $absensiGuru->kelas_id) && !isPiket($request->user()->id)) return response()->json([
            "statusCode" => 403,
            "message" => "Forbidden access.",
        ], 403);

        // Menghapus record absensi yang ditemukan
        $absensiGuru->delete();

        return new ResponseResource(200, "Absensi guru sucessfully deleted.");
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

        $leaderboard = DB::table('absensi_gurus')
        ->join('users', 'absensi_gurus.guru_pengajar_id', '=', 'users.id')
        ->select(
            'users.id as guru_pengajar_id',
            'users.name as guru_pengajar_name',
            DB::raw("SUM(CASE WHEN absensi_gurus.keterangan = 'Masuk' THEN 1 ELSE 0 END) as keterangan_masuk"),
            DB::raw("SUM(CASE WHEN absensi_gurus.keterangan = 'Tidak masuk' THEN 1 ELSE 0 END) as keterangan_tidak_masuk")
        )
        ->whereBetween('absensi_gurus.hari_tanggal', [$startOfWeek, $endOfWeek])
        ->groupBy('users.id', 'users.name')
        ->orderByDesc('keterangan_masuk')
        ->orderBy('keterangan_tidak_masuk')
        ->limit(10)
        ->get();

        return new ResponseResource(200, "Absensi guru leaderboard successfully.", $leaderboard);    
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

        $absensiGuru = AbsensiGuru::where("kelas_id", $kelasIDParams)->whereBetween("hari_tanggal", [$startDate, $endDate])->orderBy("hari_tanggal", "asc")->get();
        // Membentuk array data absensi
        $absensiGuruData = $absensiGuru->map(function ($key) use ($checkKelasData) {
            return [
                "id" => $key->id,
                "hari_tanggal" => $key->hari_tanggal,
                "kelas" => $checkKelasData,
                "jam_pembelajaran" => $key->jam_pembelajaran,
                "mata_pelajaran" => $key->mata_pelajaran,
                "guru_pengajar" => User::where("id", $key->guru_pengajar_id)->first(),
                "keterangan" => $key->keterangan,
                "foto_kegiatan" => $key->foto_kegiatan,
                "created_by" => User::where("id", $key->created_by)->first(),
                "updated_by" => User::where("id", $key->updated_by)->first(),
                "created_at" => $key->created_at,
                "updated_at" => $key->updated_at,
            ];
        });

        // Mengonversi data menjadi koleksi Laravel dan memisahkan data absensi berdasarkan hari
        $groupedData = collect($absensiGuruData)->groupBy(function ($item) {
            return Carbon::parse($item['hari_tanggal'])->translatedFormat("l, d F Y"); // Mengambil nama hari
        });

        // Cek apakah data absensi kosong
        if ($groupedData->isEmpty()) return response()->json([
            "statusCode" => 404,
            "message" => "No attendance records found for the date starting '" . $startDate->translatedFormat("d-m-Y") . "' and ending '" . $endDate->translatedFormat("d-m-Y") . "' in class '" . $checkKelasData["nama"] . "' (ID: '" . $checkKelasData["id"] . "')."
        ], 404);

        $pdf = Pdf::loadView('absensi.guru.download', ['kelasData' => $checkKelasData, 'startDate' => $startDate->translatedFormat("l, d F Y"), 'endDate' => $endDate->translatedFormat("l, d F Y"), 'groupedData' => $groupedData]);
        $pdf->setPaper('a4', 'landscape');
        $fileName = $checkKelasData['nama'] . ' ' . '(' . $startDate->translatedFormat("d-m-Y") . ' - ' . $endDate->translatedFormat("d-m-Y") . ')' . ' ' . uniqid() . '.pdf';

        $file = $pdf->download()->getOriginalContent();
        Storage::disk('public')->put('download/absensi-guru/' . $fileName, $file);

        return new ResponseResource(200, "Absensi guru download successfully.", null, $fileName);

        // return $pdf->download($checkKelasData['nama'] . ' ' . '(' . $startDate->translatedFormat("d-m-Y") . ' - ' . $endDate->translatedFormat("d-m-Y") . ')' . '.pdf');
    }
}

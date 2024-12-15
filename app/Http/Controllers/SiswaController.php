<?php

namespace App\Http\Controllers;

use App\Models\Siswa;
use App\Models\Kelas;
use App\Models\ProgramKeahlian;
use App\Models\User;
use App\Http\Resources\ResponseResource;
use Illuminate\Http\Request;
use Validator;

class SiswaController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        // Mengambil semua data siswa dari database
        $siswa = Siswa::paginate(10);

        // Memeriksa apakah data siswa kosong
        if ($siswa->isEmpty()) return response()->json([
            "statusCode" => 404,
            "message" => "No student data found.",
        ], 404);

        // Inisialisasi array untuk menyimpan data siswa
        $siswaData = [];

        // Loop melalui setiap siswa untuk membangun array data
        foreach ($siswa as $key) {
            $data["id"] = $key->id;
            $data["kelas"] = Kelas::where("id", $key->kelas_id)->first();
            $data["nama"] = $key->nama;
            $data["created_at"] = $key->created_at;
            $data["updated_at"] = $key->updated_at;

            // Menambahkan data siswa ke dalam array
            array_push($siswaData, $data);
        }

        $pagination = [
            "total" => $siswa->total(),
            "per_page" => $siswa->perPage(),
            "current_page" => $siswa->currentPage(),
            "last_page" => $siswa->lastPage(),
            "first_page_url" => $siswa->url(1),
            "last_page_url" => $siswa->url($siswa->lastPage()),
            "next_page_url" => $siswa->nextPageUrl(),
            "prev_page_url" => $siswa->previousPageUrl(),
            "path" => $siswa->path(),
            "from" => $siswa->firstItem(),
            "to" => $siswa->lastItem(),
            "data" => $siswaData
        ];

        return new ResponseResource(200, "Siswa index successfully", $pagination);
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
        if (!isKepalaSekolah($request->user()->id) && !isWaliKelas($request->user()->id, $request->kelas_id)) return response()->json([
            "statusCode" => 403,
            "message" => "Forbidden access.",
        ], 403);

        $validator = Validator::make($request->all(), [
            "kelas_id" => "required|integer|exists:kelas,id",
            "nama" => "required|string|min:3|max:50|regex:/^[a-zA-Z .]+$/|unique:siswas",
        ]);

        if ($validator->fails()) return response()->json([
            "statusCode" => 422,
            "message" => "Invalid field.",
            "errors" => $validator->errors(),
        ], 422);

        $kelas = Kelas::where("id", $request->kelas_id)->first();
        if (!$kelas) return response()->json([
            "statusCode" => 404,
            "message" => "The selected kelas id is invalid.",
        ], 404);

        $siswa = Siswa::create([
            "kelas_id" => $request->kelas_id,
            "nama" => $request->nama,
        ]);

        $siswaData = [
            "id" => $siswa->id,
            "kelas" => Kelas::where("id", $siswa->kelas_id)->first(),
            "nama" => $siswa->nama,
            "created_at" => $siswa->created_at,
            "updated_at" => $siswa->updated_at,
        ];

        return new ResponseResource(201, "Siswa successfully created.", $siswaData);
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, Siswa $siswa)
    {
        $search = $request->query('search');

        $siswa = Siswa::where("nama", 'like', '%' . $search . '%')->orderBy('nama', 'asc')->paginate(10);

        if ($siswa->isEmpty()) return response()->json([
            "statusCode" => 404,
            "message" => "No siswa data found.",
        ], 404);

        $siswaData = [];

        foreach ($siswa as $key) {
            $data["id"] = $key->id;

            $kelas = Kelas::where("id", $key->kelas_id)->first();
            $data["kelas"] = [
                "id" => $kelas->id,
                "kelas" => $kelas->kelas,
                "program_keahlian" => ProgramKeahlian::where("id", $kelas->program_keahlians_id)->first(),
                "nomor" => $kelas->nomor,
                "nama" => $kelas->kelas . " " . ProgramKeahlian::where("id", $kelas->program_keahlians_id)->first()->alias . " " . $kelas->nomor,
                "users" => User::where("id", $kelas->users_id)->first(),
                "created_at" => $kelas->created_at,
                "updated_at" => $kelas->updated_at
            ];

            $data["nama"] = $key->nama;
            $data["created_at"] = $key->created_at;
            $data["updated_at"] = $key->updated_at;

            array_push($siswaData, $data);
        }

        $pagination = [
            "total" => $siswa->total(),
            "per_page" => $siswa->perPage(),
            "current_page" => $siswa->currentPage(),
            "last_page" => $siswa->lastPage(),
            "first_page_url" => $siswa->url(1),
            "last_page_url" => $siswa->url($siswa->lastPage()),
            "next_page_url" => $siswa->nextPageUrl(),
            "prev_page_url" => $siswa->previousPageUrl(),
            "path" => $siswa->path(),
            "from" => $siswa->firstItem(),
            "to" => $siswa->lastItem(),
            "data" => $siswaData
        ];

        return new ResponseResource(200, "Siswa show successfully.", $pagination);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Siswa $siswa)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Siswa $siswa, $idParams)
    {
        if (!isKepalaSekolah($request->user()->id) && !isWaliKelas($request->user()->id, $request->kelas_id)) return response()->json([
            "statusCode" => 403,
            "message" => "Forbidden access.",
        ], 403);

        $siswa = Siswa::where("id", $idParams)->first();
        if (!$siswa) return response()->json([
            "statusCode" => 404,
            "message" => "The selected siswa id is invalid.",
        ], 404);

        $validator = Validator::make($request->all(), [
            "kelas_id" => "nullable|integer|exists:kelas,id",
            "nama" => "nullable|string|min:3|max:50|regex:/^[a-zA-Z .]+$/|unique:siswas",
        ]);

        if ($validator->fails()) return response()->json([
            "statusCode" => 422,
            "message" => "Invalid field.",
            "errors" => $validator->errors(),
        ], 422);

        $siswaUpdate = [];

        if ($request->filled('kelas_id')) $siswaUpdate["kelas_id"] = $request->kelas_id;
        if ($request->filled('nama')) $siswaUpdate["nama"] = $request->nama;

        $siswa->update($siswaUpdate);

        $siswaData = [
            "id" => $siswa->id,
            "kelas" => Kelas::where("id", $siswa->kelas_id)->first(),
            "nama" => $siswa->nama,
            "created_at" => $siswa->created_at,
            "updated_at" => $siswa->updated_at,
        ];

        return new ResponseResource(200, "Student successfully updated.", $siswaData);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Siswa $siswa, $idParams)
    {
        if (!isKepalaSekolah($request->user()->id) && !isWaliKelas($request->user()->id, $request->kelas_id)) return response()->json([
            "statusCode" => 403,
            "message" => "Forbidden access.",
        ], 403);
        
        $siswa = Siswa::where("id", $idParams)->first();
        if (!$siswa) return response()->json([
            "statusCode" => 404,
            "message" => "The selected siswa id is invalid.",
        ], 404);

        $siswa->delete();

        return new ResponseResource(200, "Student successfully deleted.");
    }
}

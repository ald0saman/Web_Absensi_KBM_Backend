<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\User;
use App\Models\Siswa;
use App\Models\ProgramKeahlian;
use App\Http\Resources\ResponseResource;
use Illuminate\Http\Request;
use Validator;

class KelasController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        // Mengambil semua data kelas dari database
        $kelas = Kelas::orderBy('program_keahlians_id', 'asc')->get();
    
        // Jika tidak ada data kelas yang ditemukan, kembalikan respons dengan pesan tidak ditemukan
        if ($kelas->isEmpty()) return response()->json([
            "statusCode" => 404,
            "message" => "No class data found."
        ], 404);
    
        $kelasGrouped = [
            "X" => [],
            "XI" => [],
            "XII" => []
        ];
    
        foreach ($kelas as $key) {
            $data["id"] = $key->id;
            $data["kelas"] = $key->kelas;
            $data["program_keahlian"] = ProgramKeahlian::where("id", $key->program_keahlians_id)->first();
            $data["nomor"] = $key->nomor;
            $data["nama"] = $key->kelas . " " . ProgramKeahlian::where("id", $key->program_keahlians_id)->first()->alias . " " . $key->nomor;
            $data["users"] = User::where("id", $key->users_id)->first();
            $data["created_at"] = $key->created_at;
            $data["updated_at"] = $key->updated_at;
    
            // Mengelompokkan kelas X
            if ($key->kelas === "X") $kelasGrouped["X"][] = $data;
            // Mengelompokkan kelas XI
            elseif ($key->kelas === "XI") $kelasGrouped["XI"][] = $data;
            // Mengelompokkan kelas XII
            elseif ($key->kelas === "XII") $kelasGrouped["XII"][] = $data;
        }
    
        return new ResponseResource(200, "Kelas index successfully", $kelasGrouped);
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
        if (!isKepalaSekolah($request->user()->id)) return response()->json([
            "statusCode" => 403,
            "message" => "Forbidden access.",
        ], 403);

        $validator = Validator::make($request->all(), [
            "kelas" => "required|in:X,XI,XII",
            "program_keahlians_id" => "required|integer|exists:program_keahlians,id",
            "nomor" => "nullable|integer|between:1,10",
            "users_id" => "nullable|integer|unique:kelas|exists:users,id",
        ]);

        if ($validator->fails()) return response()->json([
            "statusCode" => 422,
            "message" => "Invalid field.",
            "errors" => $validator->errors(),
        ], 422);

        $kelas = Kelas::where("kelas", $request->kelas)->where("program_keahlians_id", $request->program_keahlians_id)->where("nomor", $request->nomor)->first();
        if ($kelas) return response()->json([
            "statusCode" => 409,
            "message" => "The kelas has already been taken.",
        ], 409);

        // Jika users_id diisi, pastikan pengguna valid dan bukan wali kelas atau kepala sekolah
        if ($request->filled('users_id')) 
        {
            // Cek apakah pengguna yang diberikan ID-nya ada
            $user = User::where("id", $request->users_id)->first();
            if (!$user) return response()->json([
                "statusCode" => 404,
                "message" => "The selected users id is invalid.",
            ], 404);

            // Cek apakah pengguna yang ditetapkan adalah guru bukan wali kelas atau kepala sekolah
            if ($user->level !== "Guru") return response()->json([
                "statusCode" => 409,
                "message" => "This teacher cannot be appointed as a homeroom teacher because he/she currently serves as a homeroom teacher, head of a skills program, or principal.",
            ], 409);

            // Siapkan data kelas dengan users_id
            $kelasData = [
                "kelas" => $request->kelas,
                "program_keahlians_id" => $request->program_keahlians_id,
                "nomor" => $request->nomor,
                "users_id" => $request->users_id,
            ];
            
            // Buat kelas baru dengan data yang diberikan
            $kelas = Kelas::create($kelasData);
            $user->update(["level" => "Wali Kelas"]);
        }
        else 
        {
            // Siapkan data kelas tanpa users_id
            $kelasData = [
                "kelas" => $request->kelas,
                "program_keahlians_id" => $request->program_keahlians_id,
                "nomor" => $request->nomor,
            ];

            // Buat kelas baru dengan data yang diberikan
            $kelas = Kelas::create($kelasData);
        }

        $kelasData = [
            "id" => $kelas->id,
            "kelas" => $kelas->kelas,
            "program_keahlian" => ProgramKeahlian::where("id", $kelas->program_keahlians_id)->first(),
            "nomor" => $kelas->nomor,
            "nama" => $kelas->kelas . " " . ProgramKeahlian::where("id", $kelas->program_keahlians_id)->first()->alias . " " . $kelas->nomor,
            "users" => User::where("id", $kelas->users_id)->first(),
            "created_at" => $kelas->created_at,
            "updated_at" => $kelas->updated_at,
        ];

        return new ResponseResource(201, "Kelas successfully created.", $kelasData);
    }

    /**
     * Display the specified resource.
     */
    public function show(Kelas $kelas, $idParams)
    {
        // Mencari kelas berdasarkan ID yang diberikan
        $kelas = Kelas::where("id", $idParams)->first();

        // Jika kelas tidak ditemukan, kembalikan respons JSON dengan status 404
        if (!$kelas) return response()->json([
            "statusCode" => 404,
            "message" => "The selected kelas id is invalid.",
        ], 404);

        // Mendapatkan data siswa berdasarkan ID kelas yang sesuai dengan $kelas
        $siswa = Siswa::where("kelas_id", $kelas->id)->orderBy('nama', 'asc')->get();

        // Inisialisasi array untuk menyimpan data siswa
        $kelasData = [
            "id" => $kelas->id,
            "kelas" => $kelas->kelas,
            "program_keahlian" => ProgramKeahlian::where("id", $kelas->program_keahlians_id)->first(),
            "nomor" => $kelas->nomor,
            "nama" => $kelas->kelas . " " . ProgramKeahlian::where("id", $kelas->program_keahlians_id)->first()->alias . " " . $kelas->nomor,
            "users" => User::where("id", $kelas->users_id)->first(),
            "created_at" => $kelas->created_at,
            "updated_at" => $kelas->updated_at,
            "siswa" => $siswa,
        ];

        return new ResponseResource(200, "Kelas show successfully", $kelasData);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Kelas $kelas)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Kelas $kelas, $idParams)
    {
        if (!isKepalaSekolah($request->user()->id)) return response()->json([
            "statusCode" => 403,
            "message" => "Forbidden access.",
        ], 403);

        // Cek apakah kelas dengan ID yang diberikan ada
        $kelas = Kelas::where("id", $idParams)->first();
        if (!$kelas) return response()->json([
            "statusCode" => 404,
            "message" => "The selected kelas id is invalid.",
        ], 404);

        $validator = Validator::make($request->all(), [
            "kelas" => "nullable|in:X,XI,XII",
            "program_keahlians_id" => "nullable|integer|exists:program_keahlians,id",
            "number" => "nullable|integer|between:1,10",
            "users_id" => "nullable|integer|unique:kelas",
        ]);

        // Kelas
        if ($request->kelas) $kelasKelas = $request->kelas;
        else $kelasKelas = $kelas->kelas;

        // Program Keahlian
        if ($request->program_keahlians_id) $kelasProgramKeahliansId = $request->program_keahlians_id;
        else $kelasProgramKeahliansId = $kelas->program_keahlians_id;

        // Nomor
        if ($request->nomor) $kelasNomor = $request->nomor;
        else $kelasNomor = $kelas->nomor;

        $checkKelas = Kelas::where("kelas", $kelasKelas)->where("program_keahlians_id", $kelasProgramKeahliansId)->where("nomor", $kelasNomor)->first();
        if ($checkKelas && ($request->kelas || $request->program_keahlians_id || $request->nomor)) return response()->json([
            "statusCode" => 409,
            "message" => "The kelas has already been taken.",
        ], 409);

        if ($validator->fails()) return response()->json([
            "statusCode" => 422,
            "message" => "Invalid field.",
            "errors" => $validator->errors(),
        ], 422);
        
        $kelasUpdate = [];

        // Siapkan data kelas untuk diperbarui
        if ($request->filled('kelas')) $kelasUpdate["kelas"] = $kelasKelas;
        if ($request->filled('program_keahlians_id')) $kelasUpdate["program_keahlians_id"] = $kelasProgramKeahliansId;
        if ($request->filled('nomor')) 
        {
            if ((int) $request->nomor !== 0) $kelasUpdate["nomor"] = $kelasNomor;
            else if ((int) $request->nomor === 0) $kelasUpdate["nomor"] = null;
        }
        if ($request->filled('users_id')) 
        {
            // Cek apakah pengguna yang diberikan ID-nya ada
            $user = User::where("id", $request->users_id)->first();
            if ((int) $request->users_id !== 0 && !$user) return response()->json([
                "statusCode" => 404,
                "message" => "The selected users id is invalid.",
            ], 404);

            if ($user && $user->level !== "Guru") return response()->json([
                "statusCode" => 409,
                "message" => "This teacher cannot be appointed as a homeroom teacher because he/she currently serves as a homeroom teacher, head of a skills program, or principal.",
            ], 409);

            // Atur users_id ke kelasUpdate
            if ((int) $request->users_id !== 0) {
                $userOld = User::where("id", $kelas->users_id)->first();
                if ($userOld) $userOld->update(["level" => "Guru"]);
                
                $kelasUpdate["users_id"] = $request->users_id;
                $user->update(["level" => "Wali Kelas"]);
            }
            else if ((int) $request->users_id === 0) {
                $userOld = User::where("id", $kelas->users_id)->first();
                if ($userOld) $userOld->update(["level" => "Guru"]);
                
                $kelasUpdate["users_id"] = null;
            }
        }

        // Perbarui data kelas
        $kelas->update($kelasUpdate);

        $kelasData = [
            "id" => $kelas->id,
            "kelas" => $kelas->kelas,
            "program_keahlian" => ProgramKeahlian::where("id", $kelas->program_keahlians_id)->first(),
            "nomor" => $kelas->nomor,
            "nama" => $kelas->kelas . " " . ProgramKeahlian::where("id", $kelas->program_keahlians_id)->first()->alias . " " . $kelas->nomor,
            "users" => User::where("id", $kelas->users_id)->first(),
            "created_at" => $kelas->created_at,
            "updated_at" => $kelas->updated_at,
        ];

        return new ResponseResource(200, "Kelas successfully updated.", $kelasData);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Kelas $kelas, $idParams)
    {
        if (!isKepalaSekolah($request->user()->id)) return response()->json([
            "statusCode" => 403,
            "message" => "Forbidden access.",
        ], 403);
        
        // Cek apakah kelas dengan ID yang diberikan ada
        $kelas = Kelas::where("id", $idParams)->first();
        if (!$kelas) return response()->json([
            "statusCode" => 404,
            "message" => "The selected kelas id is invalid.",
        ], 404);

        $userOld = User::where("id", $kelas->users_id)->first();
        if ($userOld) $userOld->update(["level" => "Guru"]);

        // Hapus kelas yang telah ditentukan
        $kelas->delete();

        return new ResponseResource(200, "Kelas successfully deleted.");
    }
}

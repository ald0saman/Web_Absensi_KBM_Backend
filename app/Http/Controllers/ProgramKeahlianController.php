<?php

namespace App\Http\Controllers;

use App\Models\ProgramKeahlian;
use App\Models\User;
use App\Http\Resources\ResponseResource;
use Illuminate\Http\Request;
use Validator;

class ProgramKeahlianController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $programKeahlian = ProgramKeahlian::all();

        if ($programKeahlian->isEmpty()) return response()->json([
            "statusCode" => 404,
            "message" => "No program keahlian data found."
        ], 404);

        $programKeahlianData = [];

        foreach ($programKeahlian as $key) {
            $data["id"] = $key->id;
            $data["name"] = $key->name;
            $data["alias"] = $key->alias;
            $data["users"] = User::where("id", $key->users_id)->first();
            $data["created_at"] = $key->created_at;
            $data["updated_at"] = $key->updated_at;

            array_push($programKeahlianData, $data);
        }

        return new ResponseResource(200, "Program Keahlian index successfully.", $programKeahlianData);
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
            "name" => "required|string|min:3|max:50|regex:/^[a-zA-Z .]+$/|unique:program_keahlians",
            "alias" => "required|string|max:50|regex:/^[a-zA-Z .]+$/|unique:program_keahlians",
            "users_id" => "nullable|integer|unique:program_keahlians|exists:users,id",
        ]);

        if ($validator->fails()) return response()->json([
            "statusCode" => 422,
            "message" => "Invalid field.",
            "errors" => $validator->errors(),
        ], 422);

        if ($request->filled('users_id'))
        {
            // Cek apakah pengguna yang diberikan ID-nya ada
            $user = User::where("id", $request->users_id)->first();
            if (!$user) return response()->json([
                "statusCode" => 404,
                "message" => "The selected users id is invalid.",
            ], 404);

            if ($user->level !== "Guru") return response()->json([
                "statusCode" => 409,
                "message" => "The teacher cannot be appointed as head of the expertise program because the person concerned is currently serving as homeroom teacher, head of the expertise program, or principal.",
            ], 409);

            $programKeahlianData = [
                "name" => $request->name,
                "alias" => $request->alias,
                "users_id" => $request->users_id,
            ];

            $programKeahlian = ProgramKeahlian::create($programKeahlianData);
            $user->update(["level" => "Kepala Program Keahlian"]);
        }
        else
        {
            $programKeahlianData = [
                "name" => $request->name,
                "alias" => $request->alias,
            ];

            $programKeahlian = ProgramKeahlian::create($programKeahlianData);
        }

        $programKeahlianData = [
            "id" => $programKeahlian->id,
            "name" => $programKeahlian->name,
            "alias" => $programKeahlian->alias,
            "users" => User::where("id", $programKeahlian->users_id)->first(),
            "created_at" => $programKeahlian->created_at,
            "updated_at" => $programKeahlian->updated_at,
        ];

        return new ResponseResource(201, "Program Keahlian successfully created.", $programKeahlianData);
    }

    /**
     * Display the specified resource.
     */
    public function show(ProgramKeahlian $programKeahlian, $idParams)
    {
        $programKeahlian = ProgramKeahlian::where("id", $idParams)->first();
        if (!$programKeahlian) return response()->json([
            "statusCode" => 404,
            "message" => "The selected program keahlian id is invalid.",
        ], 404);

        $programKeahlianData = [
            "id" => $programKeahlian->id,
            "name" => $programKeahlian->name,
            "alias" => $programKeahlian->alias,
            "users" => User::where("id", $programKeahlian->users_id)->first(),
            "created_at" => $programKeahlian->created_at,
            "updated_at" => $programKeahlian->updated_at,
        ];

        return new ResponseResource(200, "Program Keahlian show successfully.", $programKeahlianData);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(ProgramKeahlian $programKeahlian)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, ProgramKeahlian $programKeahlian, $idParams)
    {
        if (!isKepalaSekolah($request->user()->id) && !isKepalaProgramKeahlian($request->user()->id, $idParams)) return response()->json([
            "statusCode" => 403,
            "message" => "Forbidden access.",
        ], 403);
        
        $programKeahlian = ProgramKeahlian::where("id", $idParams)->first();
        if (!$programKeahlian) return response()->json([
            "statusCode" => 404,
            "message" => "The selected program keahlian id is invalid.",
        ], 404);

        $validator = Validator::make($request->all(), [
            "name" => "nullable|string|min:3|max:50|regex:/^[a-zA-Z .]+$/|unique:program_keahlians",
            "alias" => "nullable|string|max:50|regex:/^[a-zA-Z .]+$/|unique:program_keahlians",
            "users_id" => "nullable|integer|unique:program_keahlians",
        ]);

        if ($validator->fails()) return response()->json([
            "statusCode" => 422,
            "message" => "Invalid field.",
            "errors" => $validator->errors(),
        ], 422);

        $programKeahlianUpdate = [];

        if ($request->filled('name')) $programKeahlianUpdate["name"] = $request->name;
        if ($request->filled('alias')) $programKeahlianUpdate["alias"] = $request->alias;
        if ($request->filled('users_id') && isKepalaSekolah($request->user()->id))
        {
            // Cek apakah pengguna yang diberikan ID-nya ada
            $user = User::where("id", $request->users_id)->first();
            if ((int) $request->users_id !== 0 && !$user) return response()->json([
                "statusCode" => 404,
                "message" => "The selected users id is invalid.",
            ], 404);

            if ($user && $user->level !== "Guru") return response()->json([
                "statusCode" => 409,
                "message" => "The teacher cannot be appointed as head of the expertise program because the person concerned is currently serving as homeroom teacher, head of the expertise program, or principal.",
            ], 409);

            // Atur users_id ke kelasUpdate
            if ((int) $request->users_id !== 0) {
                $userOld = User::where("id", $programKeahlian->users_id)->first();
                if ($userOld) $userOld->update(["level" => "Guru"]);
                
                $programKeahlianUpdate["users_id"] = $request->users_id;
                $user->update(["level" => "Kepala Program Keahlian"]);
            }
            else if ((int) $request->users_id === 0) {
                $userOld = User::where("id", $programKeahlian->users_id)->first();
                if ($userOld) $userOld->update(["level" => "Guru"]);

                $programKeahlianUpdate["users_id"] = null;
            }
        }

        $programKeahlian->update($programKeahlianUpdate);

        $programKeahlianData = [
            "id" => $programKeahlian->id,
            "name" => $programKeahlian->name,
            "alias" => $programKeahlian->alias,
            "users" => User::where("id", $programKeahlian->users_id)->first(),
            "created_at" => $programKeahlian->created_at,
            "updated_at" => $programKeahlian->updated_at,
        ];

        return new ResponseResource(200, "Program Keahlian successfully updated.", $programKeahlianData);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, ProgramKeahlian $programKeahlian, $idParams)
    {
        if (!isKepalaSekolah($request->user()->id)) return response()->json([
            "statusCode" => 403,
            "message" => "Forbidden access.",
        ], 403);

        $programKeahlian = ProgramKeahlian::where("id", $idParams)->first();
        if (!$programKeahlian) return response()->json([
            "statusCode" => 404,
            "message" => "The selected program keahlian id is invalid.",
        ], 404);

        $userOld = User::where("id", $programKeahlian->users_id)->first();
        if ($userOld) $userOld->update(["level" => "Guru"]);

        $programKeahlian->delete();

        return new ResponseResource(200, "Program Keahlian successfully deleted.");
    }
}

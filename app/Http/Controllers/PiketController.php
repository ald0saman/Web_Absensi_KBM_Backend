<?php

namespace App\Http\Controllers;

use App\Models\Piket;
use App\Models\User;
use App\Http\Resources\ResponseResource;
use Illuminate\Http\Request;
use Validator;

class PiketController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $piket = Piket::all();

        if ($piket->isEmpty()) return response()->json([
            "statusCode" => 404,
            "message" => "No piket data found.",
        ], 404);

        $piketData = $piket->map(function ($key) {
            return [
                "id" => $key->id,
                "hari" => $key->hari,
                "users" => User::where("id", $key->users_id)->first(),
                "level" => $key->level,
                "created_at" => $key->created_at,
                "updated_at" => $key->updated_at
            ];
        });

        $sortedPiket = $piketData->sortBy(function ($item) {
            return $item["level"] === "Koordinator" ? 0 : 1;
        });
        
        $groupedPiket = $sortedPiket->groupBy('hari');

        return new ResponseResource(200, "Piket index successfully.", $groupedPiket);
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
        // Cek apakah pengguna yang mengakses memiliki level 3 (hanya kepala sekolah)
        if (!isKepalaSekolah($request->user()->id)) return response()->json([
            "statusCode" => 403,
            "message" => "Forbidden access.",
        ], 403);

        $validator = Validator::make($request->all(), [
            "hari" => "required|in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu,Minggu",
            "users_id" => "required|integer|exists:users,id|unique:pikets,users_id",
            "level" => "required|in:Anggota,Koordinator",
        ]);

        if ($validator->fails()) return response()->json([
            "statusCode" => 422,
            "message" => "Invalid field.",
            "errors" => $validator->errors(),
        ], 422);

        $checkPiket = Piket::where("hari", $request->hari)->where("level", "Koordinator")->first();
        if ($checkPiket && $request->level === "Koordinator") return response()->json([
            "statusCode" => 409,
            "message" => "There is already a coordinator for the day '$request->hari'.",
        ], 409);

        $piket = Piket::create([
            "hari" => $request->hari,
            "users_id" => $request->users_id,
            "level" => $request->level,
        ]);

        $piketData = [
            "id" => $piket->id,
            "hari" => $piket->hari,
            "users" => User::where("id", $piket->users_id)->first(),
            "level" => $piket->level,
            "created_at" => $piket->created_at,
            "updated_at" => $piket->updated_at
        ];

        return new ResponseResource(201, "Piket successfully created.", $piketData);
    }

    /**
     * Display the specified resource.
     */
    public function show(Piket $piket, $hariParams)
    {
        $validDays = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

        if (!in_array($hariParams, $validDays)) {
            return response()->json([
                "statusCode" => 422,
                "message" => "The selected hari is invalid.",
            ], 422);
        }

        $piket = Piket::where("hari", $hariParams)->orderByRaw("CASE WHEN level = 'Koordinator' THEN 0 ELSE 1 END")->orderBy("level")->get();

        if ($piket->isEmpty()) return response()->json([
            "statusCode" => 404,
            "message" => "No piket data found for the day '$hariParams'.",
        ], 404);

        $piketData = $piket->map(function ($key) {
            return [
                "id" => $key->id,
                "hari" => $key->hari,
                "users" => User::where("id", $key->users_id)->first(),
                "level" => $key->level,
                "created_at" => $key->created_at,
                "updated_at" => $key->updated_at
            ];
        });

        return new ResponseResource(200, "Piket show successfully", $piketData);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Piket $piket)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Piket $piket, $idParams)
    {
        // Cek apakah pengguna yang mengakses memiliki level 3 (hanya kepala sekolah)
        if (!isKepalaSekolah($request->user()->id)) return response()->json([
            "statusCode" => 403,
            "message" => "Forbidden access.",
        ], 403);

        $piket = Piket::where("id", $idParams)->first();
        if (!$piket) return response()->json([
            "statusCode" => 404,
            "message" => "The selected piket id is invalid.",
        ], 404);

        $validator = Validator::make($request->all(), [
            "hari" => "nullable|in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu,Minggu",
            "level" => "nullable|in:Anggota,Koordinator",
        ]);

        if ($validator->fails()) return response()->json([
            "statusCode" => 422,
            "message" => "Invalid field.",
            "errors" => $validator->errors(),
        ], 422);

        $checkPiket = Piket::where("hari", $request->hari)->where("level", "Koordinator")->first();
        if ($checkPiket && $request->level === "Koordinator") return response()->json([
            "statusCode" => 409,
            "message" => "There is already a coordinator for the day '$request->hari'.",
        ], 409);

        $piketUpdate = [];

        if ($request->filled('hari')) $piketUpdate["hari"] = $request->hari;
        if ($request->filled('level')) $piketUpdate["level"] = $request->level;

        $piket->update($piketUpdate);

        $piketData = [
            "id" => $piket->id,
            "hari" => $piket->hari,
            "users" => User::where("id", $piket->users_id)->first(),
            "level" => $piket->level,
            "created_at" => $piket->created_at,
            "updated_at" => $piket->updated_at
        ];

        return new ResponseResource(200, "Piket successfully updated.", $piketData);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Piket $piket, $idParams)
    {
        // Cek apakah pengguna yang mengakses memiliki level 3 (hanya kepala sekolah)
        if (!isKepalaSekolah($request->user()->id)) return response()->json([
            "statusCode" => 403,
            "message" => "Forbidden access.",
        ], 403);

        $piket = Piket::where("id", $idParams)->first();
        if (!$piket) return response()->json([
            "statusCode" => 404,
            "message" => "The selected piket id is invalid.",
        ], 404);

        $piket->delete();

        return new ResponseResource(200, "Piket successfully deleted.");
    }
}

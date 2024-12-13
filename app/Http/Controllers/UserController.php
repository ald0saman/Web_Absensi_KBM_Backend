<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\ProgramKeahlian;
use App\Models\Kelas;
use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Validator;

class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index() 
    {
        $user = User::orderBy('name', 'asc')->get();

        if ($user->isEmpty()) return response()->json([
            "statusCode" => 404,
            "message" => "No users data found.",
        ], 404);

        return new UserResource(200, "User index successfully.", "", $user);
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request)
    {
        $search = $request->query('search');

        $user = User::where("name", 'like', '%' . $search . '%')->orderBy('name', 'asc')->paginate(10);

        if ($user->isEmpty()) return response()->json([
            "statusCode" => 404,
            "message" => "No users data found.",
        ], 404);

        return new UserResource(200, "User show successfully.", "", $user);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, User $user, $idParams)
    {
        if (!isKepalaSekolah($request->user()->id)) return response()->json([
            "statusCode" => 403,
            "message" => "Forbidden access.",
        ], 403);

        $user = User::where("id", $idParams)->first();
        if (!$user) return response()->json([
            "statusCode" => 404,
            "message" => "The selected user id is invalid.",
        ], 404);

        $validator = Validator::make($request->all(), [
            "name" => "nullable|string|min:3|max:50|regex:/^[a-zA-Z .]+$/",
            "username" => "nullable|string|min:3|max:25|regex:/^[a-z0-9._]+$/|unique:users",
            "password" => "nullable|string|min:8|max:25|regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).{8,}$/",
        ]);

        if ($validator->fails()) return response()->json([
            "statusCode" => 422,
            "message" => "Invalid field.",
            "errors" => $validator->errors(),
        ], 422);

        $userUpdate = [];

        if ($request->name) $userUpdate["name"] = $request->name;
        if ($request->username) $userUpdate["username"] = $request->username;
        if ($request->password) $userUpdate["password"] = bcrypt($request->password);

        $user->update($userUpdate);

        return new UserResource(200, "User update successfully.", "", $user);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, User $user, $idParams) 
    {
        if (!isKepalaSekolah($request->user()->id)) return response()->json([
            "statusCode" => 403,
            "message" => "Forbidden access.",
        ], 403);

        $user = User::where("id", $idParams)->first();
        if (!$user) return response()->json([
            "statusCode" => 404,
            "message" => "The selected user id is invalid.",
        ], 404);

        $programKeahlian = ProgramKeahlian::where("users_id", $user->id)->first();
        if ($programKeahlian) $programKeahlian->update(["users_id", null]);

        $kelas = Kelas::where("users_id", $user->id)->first();
        if ($kelas) $kelas->update(["users_id", null]);

        $user->delete();

        return new UserResource(200, "User successfully deleted.");
    }

    public function signUp(Request $request, User $user) 
    {
        if (!isKepalaSekolah($request->user()->id)) return response()->json([
            "statusCode" => 403,
            "message" => "Forbidden access.",
        ], 403);

        $validator = Validator::make($request->all(), [
            "name" => "required|string|min:3|max:50|regex:/^[a-zA-Z .]+$/",
            "username" => "required|string|min:3|max:25|regex:/^[a-z0-9._]+$/|unique:users",
            "password" => "required|string|min:8|max:25|regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).{8,}$/",
        ]);

        if ($validator->fails()) return response()->json([
            "statusCode" => 422,
            "message" => "Invalid field.",
            "errors" => $validator->errors(),
        ], 422);

        $user = User::create([
            "name" => $request->name,
            "username" => $request->username,
            "password" => bcrypt($request->password),
            "level" => "Guru",
        ]);

        $userData = [
            "id" => $user->id,
            "name" => $user->name,
            "username" => $user->username,
            "level" => $user->level,
            "created_at" => $user->created_at,
            "updated_at" => $user->updated_at,
        ];

        return new UserResource(201, "User sign up successfully.", $userData);
    }

    public function signIn(Request $request, User $user) 
    {
        $validator = Validator::make($request->all(), [
            "username" => "required|string|min:3|max:25|regex:/^[a-z0-9._]+$/",
            "password" => "required|string|min:8|max:25|regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).{8,}$/",
        ]);

        if ($validator->fails()) return response()->json([
            "statusCode" => 422,
            "message" => "Invalid field.",
            "errors" => $validator->errors(),
        ], 422);
        
        if (!Auth::attempt($request->only(["username", "password"]))) return response()->json([
            "statusCode" => 401,
            "message" => "Incorrect username or password.",
        ], 401);

        $user = User::where("username", $request->username)->first();
        $accessToken = $user->createToken("accessToken")->plainTextToken;
        $isPiket = isPiket($user->id);

        $userData = [
            "id" => $user->id,
            "name" => $user->name,
            "username" => $user->username,
            "level" => $user->level,
            "isPiket" => $isPiket,
            "created_at" => $user->created_at,
            "updated_at" => $user->updated_at,
        ];

        return new UserResource(200, "User sign in successfully.", $accessToken, $userData);
    }

    public function signOut(Request $request, User $user) 
    {
        $request->user()->currentAccessToken()->delete();
        return new UserResource(200, "User sign out successfully.");
    }
}

<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class ApiAuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        try {
            $data = $request->validate([
                'full_name' => 'required|string',
                'bio' => 'required|max:100',
                'username' => [
                    'required',
                    'string',
                    'min:3',
                    'unique:users,username',
                    'regex:/^[a-zA-Z0-9._]+$/',
                ],
                'password' => 'required|min:6',
                'is_private' => 'boolean',
            ]);
        } catch (ValidationException $e) {
            return response()->json(["message" => "Invalid Field", "errors" => $e->errors()], 422);
        }


        $user = User::create([
            ...$data,
            'password' => Hash::make($data['password']),
            'is_private' => $data['is_private'] ?? false,
        ]);

        return response()->json(["message" => "Register success", "token" => $user->createToken('auth_token')->plainTextToken, "user" => $user], 201);
    }
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'username' => 'required',
            'password' => 'required',
        ]);
        $username = User::where('username', $data['username'])->first();

        if (!$username || !Hash::check($data['password'], $username->password)) {
            return response()->json(['message' => 'Username or password wrong'], 401);
        }

        return response()->json(["message" => "Login success", "token" => $username->createToken('auth_token')->plainTextToken], 200);
    }

    /* public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'username' => 'required',
            'password' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json([
                "message" => "Validation Error",
                "data" => $validator->errors()
            ], 400);
        }

        if (auth()->attempt($request->only('username', 'password'))) {
            $user = auth()->user();

            $generateToken = Str::random(60);
            $token = hash('sha256', $generateToken);

            AccessToken::create([
                'user_id' => $user->id,
                'token' => $token
            ]);

            return response()->json($token, 200);
        }

        return response()->json([
            "message" => "Invalid Login"
        ], 401);
    } */

    public function logout(Request $request): JsonResponse
    {
        // $auth = Auth::user();

        $request->user()->currentAccessToken()->delete();
        // $request->user()->token()->delete();

        return response()->json(['message' => 'Logout success'], 201);
    }
}

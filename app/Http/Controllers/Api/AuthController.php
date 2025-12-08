<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use Tymon\JWTAuth\Facades\JWTAuth;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 400);
        }

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => 'user',
            'is_verified' => false, // Wajib verifikasi admin
        ]);

        // Tidak langsung login (return token), hanya pesan sukses
        return response()->json([
            'message' => 'Registrasi berhasil. Silakan tunggu verifikasi Admin sebelum login.',
            'user' => $user
        ], 201);
    }

    // Method Login
    public function login(Request $request)
    {
        $credentials = $request->only('email', 'password');

        if (!$token = auth()->guard('api')->attempt($credentials)) {
            return response()->json(['error' => 'Email atau password salah'], 401);
        }

        $user = auth()->guard('api')->user();

        // CEK VERIFIKASI
        if ($user->role === 'user' && !$user->is_verified) {
            auth()->guard('api')->logout();
            return response()->json(['error' => 'Akun Anda belum diverifikasi oleh Admin.'], 403);
        }

        return $this->respondWithToken($token);
    }

    public function logout()
    {
        auth()->guard('api')->logout();
        return response()->json(['message' => 'Successfully logged out']);
    }

    public function user(Request $request)
    {
        return response()->json(auth()->guard('api')->user());
    }

    public function delete()
    {
        $user = auth()->guard('api')->user();

        if (!$user) {
            return response()->json(['message' => 'User not found or not authenticated'], 404);
        }

        $user->delete();

        return response()->json(['message' => 'User account deleted successfully']);
    }

    protected function respondWithToken($token)
    {
        return response()->json([
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => JWTAuth::factory()->getTTL() * 60,
            'user' => auth()->guard('api')->user()
        ]);
    }
}

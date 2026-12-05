<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $validatedData = $request->validate([
            'email' => 'required|email|max:255',
            'password' => 'required|string|max:255',
            'device_name' => 'nullable|string|max:100',
        ]);

        $user = User::where('email', strtolower(trim($validatedData['email'])))
            ->where('role', User::ROLE_CUSTOMER)
            ->first();

        // Same message either way so the app can't be used to find out which emails exist
        if (! $user || ! $user->customer || ! Hash::check($validatedData['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => 'These email and password don\'t match a customer account.',
            ]);
        }

        $token = $user->createToken($validatedData['device_name'] ?? 'mobile')->plainTextToken;

        return response()->json([
            'token' => $token,
            'customer' => $user->customer->profileData(),
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out.']);
    }
}

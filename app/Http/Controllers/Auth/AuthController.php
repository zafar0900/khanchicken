<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('frontend.login');
    }

    public function login(Request $request)
    {
        $validatedData = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string|min:8',
        ]);

        // Only admin accounts can log in for now, customers will get their own login later
        $credentials = [
            'email' => $validatedData['email'],
            'password' => $validatedData['password'],
            'role' => User::ROLE_ADMIN,
        ];

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid credentials. Please try again.',
            ], 422);
        }

        $request->session()->regenerate();

        return response()->json([
            'success' => true,
            'redirect_url' => route('admin.dashboard'),
        ]);
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'You have been logged out.');
    }

    public function showAdminChangePassword()
    {
        return view('admin.change_password');
    }

    public function adminChangePassword(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'new_password' => ['required', 'min:8', 'confirmed', 'different:current_password'],
        ]);

        try {
            $user = Auth::user();
            $user->password = Hash::make($request->new_password);
            $user->save();

            return redirect()->route('admin.dashboard')->with('success', 'Password updated successfully!');
        } catch (\Exception $e) {
            Log::error('Admin password change failed', ['user_id' => Auth::id(), 'error' => $e->getMessage()]);

            return back()->withErrors(['error' => 'An error occurred while updating the password.']);
        }
    }
}

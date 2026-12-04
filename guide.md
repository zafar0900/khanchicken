<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use Hash;
use Str;
use mail;
use Auth;

class AuthController extends Controller
{
    public function saveUser(Request $request)
    {
        // dd($request->all());
        // Validate the incoming request
        $validatedData = $request->validate([
            'user_name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
            'termsChecked' => 'accepted', 

        ]);
    
        try {
            $token = Str::random(40); 
    
            $user = new User();
            $user->name = $validatedData['user_name'];  
            $user->email = $validatedData['email'];
            $user->password = Hash::make($validatedData['password']);
            $user->role = 0;  
            $user->verified = 0;  
            $user->remember_token = $token;
            $user->save();

            Auth::login($user);


            return response()->json([
                'success' => true,
                'redirect_url' => url("/payment/{$token}"), // Fixed the string quoting
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while saving the user.',
                'error' => $e->getMessage(), 
            ], 500);
        }
    }


    public function verifyEmail($token)
    {
        // Find the user by the provided token
        $user = User::where('remember_token', $token)->first();

        if ($user) {
            $user->verified = 0;
            $user->remember_token = null; 
            $user->save();

            return redirect()->route('login')->with('success', 'Your email has been verified! You can now log in.');
        } else {
            return redirect()->route('login')->with('error', 'Invalid verification link.');
        }
    }


    public function login(Request $request)
    {
        $validatedData = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string|min:8',
        ]);
    
        if (Auth::attempt(['email' => $validatedData['email'], 'password' => $validatedData['password']])) {
            $user = Auth::user();
    
            if ($user->verified == 0) {
                if ($user->role == 0)
                {
                    return response()->json([
                        'success' => true,
                        'redirect_url' => route('user.dashboard')  
                    ]);
                } else {
                    return response()->json([
                        'success' => true,
                        'redirect_url' => route('admin.dashboard')  
                    ]);
                }
             
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Your email is not verified. Please check your inbox to verify your email.'
                ]);
            }
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Invalid credentials. Please try again.'
            ]);
        }
    }

    public function logout()
    {
        Auth::logout();
        return redirect('/');
    }

    public function changePassword(Request $request)
    {
        $request->validate([
            'new_password' => ['required', 'min:8', 'confirmed'],
        ]);

        try {
            // Get the authenticated user
            $user = Auth::user();

            // Update the password
            $user->password = Hash::make($request->new_password);
            $user->save();

            // Redirect with success message
            return redirect()->route('user.dashboard')->with('success', 'Password updated successfully!');
        } catch (\Exception $e) {
            // Log error and redirect back with an error message
            return back()->withErrors(['error' => 'An error occurred while updating the password.']);
        }
    }

    public function admin_change_password(Request $request)
    {
        $request->validate([
            'new_password' => ['required', 'min:8', 'confirmed'],
        ]);

        try {
            // Get the authenticated user
            $user = Auth::user();

            // Update the password
            $user->password = Hash::make($request->new_password);
            $user->save();

            // Redirect with success message
            return redirect()->route('admin.dashboard')->with('success', 'Password updated successfully!');
        } catch (\Exception $e) {
            // Log error and redirect back with an error message
            return back()->withErrors(['error' => 'An error occurred while updating the password.']);
        }
    }
    
    
    
    public function forgot_password()
    {
        return view('frontend.forgot_password');
    }

    public function forgot(Request $request)
    {
        // Validate email
        $request->validate([
            'email' => 'required|email|exists:users,email',
        ]);
    
        $token = Str::random(60);

        $getUser = user::where('email', $request->email)->first();
        $getUser->remember_token = $token;
        $getUser->save();
       
    
        $resetLink = url('/reset-password/'.$token);
    
        \Mail::send('frontend.emails.forgot_password', ['resetLink' => $resetLink], function ($message) use ($request) {
            $message->to($request->email)
                ->subject('Password Reset Request');
        });
    
        return response()->json(['success' => true, 'message' => 'Password reset link sent to your email.']);
    }

    public function reset_password($token)
    {
        
        $getUser = user::where('remember_token',$token)->first();

        if(!empty($getUser)) {
            // dd($token);
            $data['token'] = $token;
            return view('frontend.reset_password',$data);
        }else {
            abort(404);
        }
    }
    public function reset_password_user(Request $request)
    {
        $request->validate([
            'password' => 'required|min:8',
            'confirm_password' => 'required|same:password',
            'token' => 'required'
        ]);
    
        $resetRequest = User::where('remember_token', $request->token)->first();
    
        if (!$resetRequest) {
            return response()->json(['success' => false, 'message' => 'Invalid or expired token.'], 400);
        }
    
        $user = User::where('email', $resetRequest->email)->first();
    
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'User not found.'], 404);
        }
    
        // Update the password
        $user->password = Hash::make($request->password);
        $user->remember_token  = null;
        $user->save();
    
        // Delete token after successful reset
    
        return response()->json(['success' => true, 'message' => 'Password successfully reset.']);
    
    }


    public function destroy($id)
    {
        $user = User::find($id);
        
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'User not found'], 404);
        }

        try {
            // Tables that have user_id and need deletion
            $tables = ['answer', 'history_org_info', 'history_pre_ass', 'hstory_answer', 'invoice'];

            // Delete related records
            foreach ($tables as $table) {
                \DB::table($table)->where('user_id', $id)->delete();
            }

            // Delete the user
            $user->delete();

            return response()->json(['success' => true, 'message' => 'User deleted successfully']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Error deleting user', 'error' => $e->getMessage()], 500);
        }
    }





    

    

    
}

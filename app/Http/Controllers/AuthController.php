<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class AuthController extends Controller
{
    public function register()
    {
        return view('auth.register');
    }
    public function registerstore(Request $request)
    {
        $data = $request->validate([
            "full_name" => "required|max:255",
            "username" => "required|min:8|max:255|unique:users",
            "password" => "required|min:8|max:255",
            "password_confirmation" => "required|min:8|max:255",
        ]);

        if ($data['password_confirmation'] == $data['password']) {
            $data['full_name'] = Str::of($data['full_name'])->trim()->lower()->title();
            $data['username'] = Str::of($data['username'])->trim()->lower();
            $data['password'] = Hash::make($data['password']);

            User::create($data);
            return redirect('/auth/login')->with('success', 'Account successfully created!');
        }

        return redirect()->back()->with('notmatch', 'Password confirmation does not match with password.');
    }

    public function login()
    {
        return view('auth.login');
    }
    public function loginstore(Request $request)
    {
        $data = $request->validate([
            'username' => 'required',
            'password' => 'required',
        ]);

        if (Auth::attempt($data)) {
            $request->session()->regenerate();
            return redirect()->intended('/');
        }

        return redirect()->back()->with('failed', 'Login failed. Username or password wrong!');
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/auth/login');
    }
}

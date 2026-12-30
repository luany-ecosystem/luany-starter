<?php

namespace App\Controllers\Auth;

use App\Models\User;
use Luany\Core\Http\Request;
use Luany\Core\Http\Response;

/** Create an account: the user is logged in and gets the verification email. */
class RegisterController extends AccountController
{
    public function show(): string
    {
        return view('auth.register');
    }

    public function register(Request $request): Response
    {
        $data = validate($this->form($request), [
            'name'     => 'required|string|max:120',
            'email'    => 'required|email|max:150|unique:users,email',
            'password' => 'required|string|min:8|max:255|confirmed',
        ], '/register');

        $user = User::create([
            'name'     => $data['name'],
            'email'    => $data['email'],
            'password' => app('hash')->make($data['password']),
        ]);

        auth()->login($user);
        EmailVerificationController::sendLink($user);

        return redirect('/dashboard');
    }
}

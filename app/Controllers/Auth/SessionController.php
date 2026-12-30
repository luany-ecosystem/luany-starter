<?php

namespace App\Controllers\Auth;

use Luany\Core\Http\Request;
use Luany\Core\Http\Response;

/** Log in and log out. */
class SessionController extends AccountController
{
    public function show(): string
    {
        return view('auth.login');
    }

    public function login(Request $request): Response
    {
        $data = validate($this->form($request), [
            'email'    => 'required|email|max:150',
            'password' => 'required|string',
        ], '/login');

        if (!auth()->attempt(['email' => $data['email'], 'password' => $data['password']])) {
            session()->flash('errors', ['email' => ['The email or the password is not correct.']]);
            session()->flash('_old_input', ['email' => $data['email']]);

            return redirect('/login');
        }

        return redirect(auth()->intended('/dashboard'));
    }

    public function logout(): Response
    {
        auth()->logout();
        flash('success', 'You are logged out.');

        return redirect('/');
    }
}

<?php

namespace App\Controllers\Auth;

use Luany\Core\Http\Request;
use Luany\Core\Http\Response;
use Luany\Framework\Auth\PasswordBroker;

/** A forgotten password: ask for a link by email, and choose a new one. */
class PasswordController extends AccountController
{
    public function request(): string
    {
        return view('auth.forgot-password');
    }

    public function send(Request $request): Response
    {
        $email = validate($this->form($request), ['email' => 'required|email|max:150'], '/forgot-password')['email'];

        $status = app('auth.passwords')->sendResetLink(['email' => $email], $request->ip(),
            function (object $user, string $token) use ($email): void {
                mailer()->to($email, (string) $user->name)
                    ->subject('Reset your password')
                    ->send('emails.reset-password', [
                        'name' => $user->name,
                        'url'  => url('/reset-password?token=' . $token . '&email=' . rawurlencode($email)),
                    ]);
            });

        // The same message for any email: it does not tell which accounts exist.
        $status === PasswordBroker::THROTTLED
            ? flash('warning', 'Too many requests. Please try again in a few minutes.')
            : flash('success', 'If the email is registered, we have sent a link to reset the password.');

        return redirect('/forgot-password');
    }

    public function showReset(Request $request): string
    {
        return view('auth.reset-password', [
            'token' => (string) $request->query('token', ''),
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function reset(Request $request): Response
    {
        $form = $this->form($request);
        $back = '/reset-password?' . http_build_query([
            'token' => is_string($form['token'] ?? null) ? $form['token'] : '',
            'email' => is_string($form['email'] ?? null) ? $form['email'] : '',
        ]);
        $data = validate($form, [
            'token'    => 'required|string',
            'email'    => 'required|email',
            'password' => 'required|string|min:8|max:255|confirmed',
        ], $back);

        $status = app('auth.passwords')->reset([
            'email'    => $data['email'],
            'token'    => $data['token'],
            'password' => $data['password'],
        ]);

        if ($status !== PasswordBroker::PASSWORD_RESET) {
            flash('error', 'The password reset link is not valid or has expired. Ask for a new one.');

            return redirect('/forgot-password');
        }

        flash('success', 'Password changed. You can log in now.');

        return redirect('/login');
    }
}

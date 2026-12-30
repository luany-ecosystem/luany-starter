<?php

namespace App\Controllers\Auth;

use App\Models\User;
use Luany\Core\Http\Request;
use Luany\Core\Http\Response;

/** Confirm the email: the notice, the signed link and sending it again. */
class EmailVerificationController extends AccountController
{
    public function notice(): string|Response
    {
        $user = auth()->user();
        if ($user instanceof User && $user->hasVerifiedEmail()) {
            return redirect('/dashboard');
        }

        return view('auth.verify-email', ['user' => $user]);
    }

    /** GET /email/verify?id=…&hash=…&expires=…&signature=… (behind ValidateSignature) */
    public function verify(Request $request): Response
    {
        $id   = $request->query('id');
        $user = is_string($id) && ctype_digit($id) ? User::find((int) $id) : null;

        if ($user === null || !app('auth.verification')->verify($request, $user->getKey(), $user->email)) {
            abort(403, 'This link is not valid or has expired.');
        }

        if (!$user->hasVerifiedEmail()) {
            // Not fillable from a form: only this link sets it.
            $user->forceFill(['email_verified_at' => date('Y-m-d H:i:s')])->save();
        }
        flash('success', 'Email confirmed. Thank you!');

        return redirect(auth()->check() ? '/dashboard' : '/login');
    }

    public function resend(): Response
    {
        $user = auth()->user();
        if ($user instanceof User && !$user->hasVerifiedEmail()) {
            self::sendLink($user);
        }
        flash('success', 'We sent a new link to your email.');

        return redirect('/email/verify-notice');
    }

    public static function sendLink(User $user): void
    {
        mailer()->to($user->email, $user->name)
            ->subject('Confirm your email')
            ->send('emails.verify-email', [
                'name' => $user->name,
                'url'  => url(app('auth.verification')->url($user->getKey(), $user->email)),
            ]);
    }
}

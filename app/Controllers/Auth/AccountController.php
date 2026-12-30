<?php

namespace App\Controllers\Auth;

use App\Controllers\Controller;
use Luany\Core\Http\Request;

/** What the account forms share. */
abstract class AccountController extends Controller
{
    /**
     * The form, with the email in lower case and without spaces around it:
     * "Ana@Example.com" and "ana@example.com" are the same account.
     *
     * @return array<string, mixed>
     */
    protected function form(Request $request): array
    {
        $data = $request->body();
        if (is_string($data['email'] ?? null)) {
            $data['email'] = strtolower(trim($data['email']));
        }

        return $data;
    }
}

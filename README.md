# Luany Starter

A [Luany](https://docs.luany.dev) application with accounts that work from the first minute:

- registration, log in and log out;
- password reset by email;
- email confirmation;
- a dashboard for confirmed accounts;
- limits on every account form, and tests for all of it.

It is the [skeleton](https://github.com/luany-ecosystem/luany) plus the code of the accounts, in your project, for you to change.

## Create a project

You need PHP 8.2+ (`pdo_sqlite`, `pdo_mysql` or `pdo_pgsql`, and `mbstring`), Composer and the [Luany CLI](https://github.com/luany-ecosystem/luany-cli) 2.0. Node.js is only for live reload.

```bash
composer global require luany/cli
luany new my-app --starter
cd my-app
luany dev          # http://localhost:8000
```

In development, emails go to the log in `storage/logs`: copy the links from there. To send them for real, configure SMTP in `.env`:

```dotenv
MAIL_MAILER=smtp
MAIL_FROM_ADDRESS=hello@example.com
MAIL_HOST=smtp.example.com
MAIL_PORT=587
MAIL_USERNAME=...
MAIL_PASSWORD=...
```

## What is where

```
app/Controllers/Auth/     SessionController, RegisterController, PasswordController,
                          EmailVerificationController
app/Middleware/           ThrottleForms: the limit of the account forms
app/Models/User.php       the account
config/auth.php           model, addresses and limit
database/migrations/      users, password_reset_tokens
routes/http.php           every route
views/auth/               login, register, forgot-password, reset-password, verify-email
views/emails/             verify-email, reset-password
tests/Feature/            AccountTest: the complete flows; WorkerModeTest: nothing of one
                          visitor reaches the next
```

| Route | |
|---|---|
| `GET/POST /register` | Creates the account, logs in and sends the confirmation email |
| `GET/POST /login`, `POST /logout` | |
| `GET/POST /forgot-password` | Asks for the link. The answer is the same whether the account exists or not |
| `GET/POST /reset-password` | A new password, with the token of the email |
| `GET /email/verify` | The signed link of the email, valid for one hour |
| `GET /email/verify-notice`, `POST /email/resend` | The notice, and another link |
| `GET /dashboard` | Only logged in and with the email confirmed |

## Security

Passwords use Argon2id (or bcrypt). The session gets a new id at log in. Reset tokens are stored as a hash, work once and last 60 minutes. Confirmation links are signed with `APP_KEY` and belong to the current email, so changing `APP_KEY` invalidates the ones already sent.

Each account form accepts 5 requests a minute by IP address. If many users share one address (offices, universities), raise `AUTH_THROTTLE_MAX` in `.env`. Behind a load balancer or CDN, set `TRUSTED_PROXIES`, so the limit counts the visitor's address.

## Tests

```bash
composer test
```

## Documentation

[Authentication](https://docs.luany.dev/en/docs/authentication) · [Mail](https://docs.luany.dev/en/docs/mail) · [Testing](https://docs.luany.dev/en/docs/testing)

## Upgrading

Version 1.x is written in Portuguese, with [`luany/pt`](https://github.com/luany-ecosystem/luany-pt). It stays on 1.x of every package and gets fixes only.

## License

MIT

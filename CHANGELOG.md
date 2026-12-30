# Changelog — luany/starter

All notable changes to this project are documented here.
Format follows [Keep a Changelog](https://keepachangelog.com/en/1.0.0/).
Versioning follows [Semantic Versioning](https://semver.org/).

---

## [2.0.0] — Unreleased

### Changed
- **The starter is in English**: code, addresses (`/login`, `/register`, `/dashboard`…), pages and emails. The accounts work as in 1.x. The project in Portuguese stays on 1.x.
- It is the skeleton of 2.0 plus the accounts, with the same `bootstrap/app.php`, home page and error pages.
- The texts are in the views, not in `lang/`.
- The tests use `Luany\Framework\Testing\TestCase`.
- Requires luany/framework 2.0 and luany/database 2.0.

### Removed
- `luany/pt`, the texts in `lang/`, and the Kernel, Handler and middleware that the framework replaces.

## [1.6.1] — 2026-12-30

### Changed
- `AGENTS.md` tells coding assistants the Portuguese names of luany/pt 1.4: `autorizar`, `armazenamento`, `despachar`, `agenda`, `correio`, `autenticacao`, `lembrar`.

## [1.6.0] — 2026-12-30

### Added
- Every error page has the look of the application and is in its language (`APP_LOCALE`, or the visitor's with `LocaleMiddleware`): 403, 419 (expired form) and 429 (too many requests) were a line of English text. `views/errors/erro.lte` replaces `404.lte` and `500.lte`, whose texts were in English; the texts are in `lang/` (`erro.*`). A text written by the application is kept.

### Changed
- Requires luany/pt 1.4: Portuguese names for the rest of the framework, and addresses such as `/livros/criar`.
- After `luany novo --starter`, the install script no longer repeats the next steps, one of which was already done.

## [1.5.0] — 2026-12-29

### Added
- `.env.example`: `QUEUE_DRIVER` and `STORAGE_DISK`, with the settings of S3.
- `AGENTS.md` explains authorization, file storage, the queue, the scheduler and the cache.

### Changed
- **Requires luany/framework 1.22** and luany/database 1.16: data cache, file storage, authorization, API tokens, queue and scheduler. Nothing needs to be configured to go on as before.
- `.gitignore`: the page and data caches and `storage/app/`, where uploaded files go. In an existing project, add the lines `/storage/cache/pages/`, `/storage/cache/data/` and `/storage/app/`.

### Fixed
- Three files of the page cache were in the repository since 1.4.0. In an existing project: `git rm -r --cached storage/cache/pages`.

## [1.4.0] — 2026-12-28

### Changed
- **Requires luany/framework 1.18** (security fixes in the page cache, sessions and validation) and luany/database 1.13. Read their changelogs before updating an existing project.
- Changing or resetting a password now ends the sessions opened with the old one.

## [1.3.0] — 2026-12-28

### Changed
- **The layout no longer contains `<meta name="csrf-token">`.** `csrf_token()` opens a session, so every visitor of every page, crawlers included, got a session file and a cookie, although nothing shipped here reads the tag. Now only pages with a form (`@csrf`) open one.
  - Forms are unchanged.
  - If your JavaScript sends `X-CSRF-TOKEN`, add the tag to the pages that need it: `@push('head') <meta name="csrf-token" content="{{ csrf_token() }}"> @endpush`.
  - Existing projects keep their layout; delete the line there too if nothing reads it.
  - *Corrected on 2026-12-28: the figure first published here (1 585 → 4 006 requests per second) came from a benchmark whose query had no index. See the current figures in [luany-benchmarks](https://github.com/luany-ecosystem/luany-benchmarks#page-cache).*

## [1.2.0] — 2026-12-27

### Added
- **Worker mode** (luany/framework 1.16):
  - Under FrankenPHP worker mode, `public/index.php` hands over to `Worker::run($app)`. The app boots once and serves every request from memory, then `Kernel::reset()` cleans up after each request (logged-in user, session, locale).
  - Anywhere else, the front controller runs as before.
  - Try it with `luany serve --worker` (luany/cli 1.18).
- `tests/Feature/WorkerModeTest.php`: the account flows go through `StateLeakDetector`.
  - Two members alternate: login, dashboard, logout.
  - A guest arrives right after them.
  - The test fails if a guest sees a member's dashboard or anything else leaks between visitors.
- `.gitignore` covers the caches written by `luany optimize` (`storage/cache/`).

### Changed
- `luany/framework` is now `^1.16`.

## [1.1.1] — 2026-12-12

### Fixed
- **Login failed when the email had capitals or spaces**: registration stores the email in lower case, but login compared it as typed, so `Ana@exemplo.ao` (phones capitalise the first letter) could not sign in. Registering `ANA@exemplo.ao` when `ana@exemplo.ao` existed passed the `unico` rule and ended in a 500 (UNIQUE index). The email is now trimmed and lower-cased before validation in registration, login and password reset (`Controller::comEmailNormalizado()`).

## [1.1.0] — 2026-12-04

### Added
- `AGENTS.md` em português (e `CLAUDE.md`, que o importa): o que os assistentes de código — Claude Code, Copilot, Cursor, Codex — precisam de saber sobre o projeto (API do `luany/pt`, diretivas em português, comandos `criar:*`), para não escreverem código do Laravel. Atualize-o com `luany ia:contexto` (luany/cli 1.16); as suas notas fora dos marcadores luany são mantidas.

## [1.0.1] — 2026-11-24

### Fixed
- The install message and the README say that `luany migrar` needs luany/cli 1.13+ (older CLIs: `luany migrate`, or `luany self-update`). Found in the first install from Packagist.

## [1.0.0] — 2026-11-24

### Added
- First release: the Luany skeleton (1.7) with accounts, in Portuguese.
  - Sign-up, login, logout, password reset by email, email verification, a panel for verified accounts.
  - Portuguese code: `Utilizador` (`luany/pt` `Modelo`), controllers with `vista()` / `validar()` / `redirecionar()`, `Esquema`/`Tabela` migrations, `Rota` routes, views with Portuguese directives, `data()` dates.
  - `APP_LOCALE=pt_AO` (→ `pt` → `en`), `LUANY_SYNTAX=pt`, `LUANY_DEV_LANGUAGE=pt`, `APP_TIMEZONE=Africa/Luanda`.
  - Every text (titles, buttons, messages, emails) in `lang/pt.php` and `lang/en.php`; views and controllers use `traduzir()`.
  - `LimitarTentativas`: 5 requests per minute per IP and route on every account form, configurable (`config/auth.php` → `throttle`, `AUTH_THROTTLE_MAX`, `AUTH_THROTTLE_SECONDS`).
  - Feature tests for every flow (fresh application per request, as under PHP-FPM).

<?php

namespace Tests\Feature;

use Luany\Core\Http\Request;
use Luany\Core\Http\Response;
use Luany\Database\Migration\MigrationRunner;
use Luany\Framework\Application;
use Luany\Framework\Testing\AssertsNoStateLeaks;
use Luany\Framework\Testing\Visit;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase as BaseTestCase;

/**
 * Worker mode (FrankenPHP): one booted app serves every request. The real
 * account flows run for two members and a guest, with real sessions, and
 * StateLeakDetector checks that nothing of one visitor reaches the next.
 */
class WorkerModeTest extends BaseTestCase
{
    use AssertsNoStateLeaks;

    private string $database;

    protected function setUp(): void
    {
        $this->forgetAttempts();
        $this->database = sys_get_temp_dir() . '/luany-starter-worker-' . bin2hex(random_bytes(4)) . '.sqlite';
        touch($this->database);
        putenv('DB_NAME=' . $this->database);
        $_ENV['DB_NAME'] = $_SERVER['DB_NAME'] = $this->database;
        $_COOKIE = [];
    }

    protected function tearDown(): void
    {
        @unlink($this->database);
        $this->forgetAttempts();
    }

    private function forgetAttempts(): void
    {
        foreach (glob(dirname(__DIR__, 2) . '/storage/rate-limits/*') ?: [] as $file) {
            @unlink($file);
        }
    }

    private function app(): Application
    {
        $app = require dirname(__DIR__, 2) . '/bootstrap/app.php';
        $app->make(\Luany\Framework\Http\Kernel::class)->boot();
        (new MigrationRunner($app->make('db'), dirname(__DIR__, 2) . '/database/migrations'))->run();

        foreach ([['Ana Gola', 'ana@example.com'], ['Bruno Lima', 'bruno@example.com']] as [$name, $email]) {
            $user = \App\Models\User::create(['name' => $name, 'email' => $email, 'password' => app('hash')->make('secret-123')]);
            $user->forceFill(['email_verified_at' => date('Y-m-d H:i:s')])->save();
        }

        return $app;
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_account_flows_leak_nothing_between_visitors(): void
    {
        $this->assertNoStateLeaks($this->app(), function (int $round): array {
            [$name, $email] = $round === 1 ? ['Ana Gola', 'ana@example.com'] : ['Bruno Lima', 'bruno@example.com'];
            $server = ['REMOTE_ADDR' => '127.0.0.1'];

            return [
                Visit::as('member', new Request('GET', '/login', server: $server)),
                Visit::as('member', fn () => new Request('POST', '/login', body: ['_token' => csrf_token(), 'email' => $email, 'password' => 'secret-123'], server: $server),
                    fn (Response $r) => $this->assertSame('/dashboard', $r->getHeaders()['Location'] ?? null, $r->getBody())),
                Visit::as('member', new Request('GET', '/dashboard', server: $server),
                    fn (Response $r) => $this->assertStringContainsString($name, $r->getBody())),
                // Someone else, right after, on the same worker.
                Visit::as('guest', new Request('GET', '/dashboard', server: $server),
                    fn (Response $r) => $this->assertSame('/login', $r->getHeaders()['Location'] ?? null, 'a guest is sent to the login page')),
                Visit::as('guest', new Request('GET', '/', server: $server),
                    fn (Response $r) => $this->assertStringNotContainsString($name, $r->getBody())),
                // The member is still logged in; logging out ends it.
                Visit::as('member', new Request('GET', '/dashboard', server: $server),
                    fn (Response $r) => $this->assertStringContainsString($name, $r->getBody())),
                Visit::as('member', fn () => new Request('POST', '/logout', body: ['_token' => csrf_token()], server: $server)),
                Visit::as('member', new Request('GET', '/dashboard', server: $server),
                    fn (Response $r) => $this->assertSame('/login', $r->getHeaders()['Location'] ?? null)),
            ];
        });
    }
}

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
        foreach (glob(dirname(__DIR__, 2) . '/storage/rate-limits/*') ?: [] as $file) {
            @unlink($file);
        }
        $this->database = sys_get_temp_dir() . '/luany-starter-worker-' . bin2hex(random_bytes(4)) . '.sqlite';
        touch($this->database);
        putenv('DB_NAME=' . $this->database);
        $_ENV['DB_NAME'] = $_SERVER['DB_NAME'] = $this->database;
        $_COOKIE = [];
    }

    protected function tearDown(): void
    {
        @unlink($this->database);
    }

    private function app(): Application
    {
        $app = require dirname(__DIR__, 2) . '/bootstrap/app.php';
        $app->make(\Luany\Framework\Http\Kernel::class)->boot();
        (new MigrationRunner($app->make('db'), dirname(__DIR__, 2) . '/database/migrations'))->run();

        foreach ([['Ana Gola', 'ana@exemplo.ao'], ['Bruno Lima', 'bruno@exemplo.ao']] as [$nome, $email]) {
            $user = \App\Models\Utilizador::criar(['nome' => $nome, 'email' => $email, 'password' => app('hash')->make('segredo123')]);
            $user->forceFill(['email_verified_at' => date('Y-m-d H:i:s')])->save();
        }

        return $app;
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_account_flows_leak_nothing_between_visitors(): void
    {
        $this->assertNoStateLeaks($this->app(), function (int $round): array {
            [$nome, $email] = $round === 1 ? ['Ana Gola', 'ana@exemplo.ao'] : ['Bruno Lima', 'bruno@exemplo.ao'];
            $server = ['REMOTE_ADDR' => '127.0.0.1'];

            return [
                Visit::as('member', new Request('GET', '/entrar', server: $server)),
                Visit::as('member', fn () => new Request('POST', '/entrar', body: ['_token' => csrf_token(), 'email' => $email, 'password' => 'segredo123'], server: $server),
                    fn (Response $r) => $this->assertSame('/painel', $r->getHeaders()['Location'] ?? null, $r->getBody())),
                Visit::as('member', new Request('GET', '/painel', server: $server),
                    fn (Response $r) => $this->assertStringContainsString($nome, $r->getBody())),
                // Someone else, right after, on the same worker.
                Visit::as('guest', new Request('GET', '/painel', server: $server),
                    fn (Response $r) => $this->assertSame('/entrar', $r->getHeaders()['Location'] ?? null, 'a guest is sent to the login page')),
                Visit::as('guest', new Request('GET', '/', server: $server),
                    fn (Response $r) => $this->assertStringNotContainsString($nome, $r->getBody())),
                // The member is still logged in; logging out ends it.
                Visit::as('member', new Request('GET', '/painel', server: $server),
                    fn (Response $r) => $this->assertStringContainsString($nome, $r->getBody())),
                Visit::as('member', fn () => new Request('POST', '/sair', body: ['_token' => csrf_token()], server: $server)),
                Visit::as('member', new Request('GET', '/painel', server: $server),
                    fn (Response $r) => $this->assertSame('/entrar', $r->getHeaders()['Location'] ?? null)),
            ];
        });
    }
}

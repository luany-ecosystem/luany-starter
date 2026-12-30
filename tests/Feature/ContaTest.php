<?php

namespace Tests\Feature;

use App\Models\Utilizador;
use Luany\Core\Http\Request;
use Luany\Core\Http\Response;
use Luany\Framework\Exceptions\HttpException;

class ContaTest extends TestCase
{
    public function test_home_page(): void
    {
        $response = $this->get('/');

        $this->assertSame(200, $response->getStatusCode());
        $this->assertStringContainsString('já tem contas.', $response->getBody());
        $this->assertStringContainsString('lang="pt-AO"', $response->getBody());
        $this->assertStringContainsString('href="/registo"', $response->getBody());
    }

    public function test_registration_sends_the_verification_email_and_the_link_verifies(): void
    {
        $this->register();

        $utilizador = Utilizador::primeiroOnde('email = ?', ['ana@exemplo.ao']);
        $this->assertNotNull($utilizador);
        $this->assertNotSame('segredo123', $utilizador->getAttribute('password'), 'password is hashed');
        $this->assertTrue(auth()->check());

        // Not verified yet: the panel sends to the notice.
        $this->assertRedirect($this->get('/painel'), '/email/verificar-aviso');
        $this->assertStringContainsString('ana@exemplo.ao', $this->get('/email/verificar-aviso')->getBody());

        $this->assertSame('Confirme o seu email', $this->emails()[0]->subject);
        $link = $this->linkInLastEmail();
        $this->assertStringStartsWith('/email/verificar?', $link);

        $response = $this->get($link);
        $this->assertSame('no-referrer', $response->getHeaders()['Referrer-Policy'] ?? null);
        $this->assertRedirect($response, '/painel');

        $painel = $this->get('/painel');
        $this->assertSame(200, $painel->getStatusCode());
        $this->assertStringContainsString('Olá, Ana Gola', $painel->getBody());
        $this->assertMatchesRegularExpression('/\d{1,2} de [a-zç]+ de \d{4}/u', $painel->getBody(), 'data() in Portuguese');
    }

    public function test_error_pages_are_in_portuguese_and_look_like_the_application(): void
    {
        $response = $this->get('/nao-existe');
        $this->assertSame(404, $response->getStatusCode());
        $this->assertStringContainsString('<h1>Página não encontrada</h1>', $response->getBody());
        $this->assertStringContainsString('Voltar ao início', $response->getBody());

        // The answer of a middleware: a form without its token.
        $response = $this->send(new Request('POST', '/entrar', body: ['email' => 'x']));
        $this->assertSame(419, $response->getStatusCode());
        $this->assertStringContainsString('<h1>Esta página expirou</h1>', $response->getBody());
        $response = $this->send(new Request('POST', '/entrar', body: ['email' => 'x'], headers: ['Accept' => 'application/json']));
        $this->assertSame('{"message":"CSRF token mismatch."}', $response->getBody());

        for ($i = 0; $i < 6; $i++) {
            $response = $this->post('/entrar', ['email' => 'a@b.ao', 'password' => 'x']);
        }
        $this->assertSame(429, $response->getStatusCode());
        $this->assertStringContainsString('<h1>Demasiados pedidos</h1>', $response->getBody());
        $this->assertArrayHasKey('Retry-After', $response->getHeaders());
        $this->assertStringStartsWith('text/html', $response->getHeaders()['Content-Type']);
    }

    public function test_error_pages_keep_the_text_of_the_application(): void
    {
        $this->get('/');
        $page = fn (Response $r, array $headers = []): Response => (new \App\Http\Middleware\PaginasDeErro())->handle(new Request('GET', '/x', headers: $headers), static fn () => $r);

        $body = $page(Response::make('Conta suspensa. Fale com o Zé &amp; a Ana.', 403))->getBody();
        $this->assertStringContainsString('<p>Conta suspensa. Fale com o Zé &amp; a Ana.</p>', $body);
        $this->assertStringContainsString('<h1>Sem acesso</h1>', $body);

        // The framework's own texts, in English or translated (luany/framework 1.23), give way to lang/.
        app('translator')->has('http.link') && $this->assertStringContainsString(traduzir('erro.403.texto'), $page(Response::make(traduzir('http.link'), 403))->getBody());
        foreach (['Invalid or expired link.' => 403, 'CSRF token mismatch.' => 419, '' => 403] as $text => $status) {
            $this->assertStringContainsString(traduzir("erro.{$status}.texto"), $page(Response::make($text, $status))->getBody());
        }

        $plain = ['Content-Type' => 'text/plain; charset=UTF-8'];
        $this->assertSame('Quota', $page(Response::make('Quota', 429, $plain))->getBody());
        $this->assertStringContainsString(traduzir('erro.429.texto'), $page(Response::make('Too Many Requests', 429, $plain))->getBody());
        foreach ([Response::json(['a' => 1], 403), Response::make('<p>Minha página</p>', 403), Response::make('Não', 404)] as $response) {
            $before = $response->getBody();
            $this->assertSame($before, $page($response)->getBody());
        }
    }

    public function test_error_page_of_abort_and_of_the_server(): void
    {
        $this->get('/');
        $handler = new \App\Exceptions\Handler(false);
        $this->assertStringContainsString('<p>Produto &lt;esgotado&gt;</p>', $handler->render(new HttpException(404, 'Produto <esgotado>'))->getBody());
        $page = $handler->render(new \RuntimeException('segredo'))->getBody();
        $this->assertStringContainsString('<h1>Algo correu mal</h1>', $page);
        $this->assertStringNotContainsString('segredo', $page);
        $page = $handler->render(new HttpException(503, 'base de dados x'))->getBody();
        $this->assertStringNotContainsString('base de dados x', $page);
    }

    public function test_tampered_verification_link_is_rejected(): void
    {
        $this->register();
        $link = $this->linkInLastEmail();

        $this->assertSame(403, $this->get(str_replace('id=1', 'id=2', $link))->getStatusCode());
        $this->assertSame(403, $this->get($link . 'x')->getStatusCode());
    }

    public function test_validation_messages_are_in_portuguese(): void
    {
        $response = $this->post('/registo', ['nome' => '', 'email' => 'não-é-email', 'password' => 'curta', 'password_confirmation' => 'outra']);
        $this->assertRedirect($response, '/registo');

        $page = $this->get('/registo')->getBody();
        $this->assertStringContainsString('O campo nome é obrigatório.', $page);
        $this->assertStringContainsString('O campo email tem de ser um email válido.', $page);
        $this->assertStringContainsString('O campo password tem de ter pelo menos 8 caracteres.', $page);
        $this->assertStringContainsString('value="não-é-email"', $page, 'old input kept');
    }

    public function test_email_is_unique(): void
    {
        $this->register();
        $this->post('/sair');
        $this->register(['nome' => 'Outra']);

        $this->assertStringContainsString('O valor de email já está registado.', $this->get('/registo')->getBody());
    }

    public function test_email_case_and_spaces_do_not_matter(): void
    {
        $this->register();
        $this->post('/sair');

        $this->post('/entrar', ['email' => '  Ana@Exemplo.AO ', 'password' => 'segredo123']);
        $this->assertTrue(auth()->check(), 'login with the email in capitals');
        $this->post('/sair');

        $response = $this->post('/registo', [
            'nome' => 'Outra', 'email' => 'ANA@EXEMPLO.AO', 'password' => 'segredo123', 'password_confirmation' => 'segredo123',
        ]);
        $this->assertNotSame(500, $response->getStatusCode(), 'a duplicate in capitals must not hit the UNIQUE index');
        $this->assertStringContainsString('O valor de email já está registado.', $this->get('/registo')->getBody());
    }

    public function test_login_and_logout(): void
    {
        $this->register();
        $this->post('/sair');
        $this->assertFalse(auth()->check());
        $this->assertRedirect($this->get('/painel'), '/entrar');

        $this->post('/entrar', ['email' => 'ana@exemplo.ao', 'password' => 'errada']);
        $this->assertFalse(auth()->check());
        $this->assertStringContainsString('O email ou a palavra-passe não estão corretos.', $this->get('/entrar')->getBody());

        $response = $this->post('/entrar', ['email' => 'ana@exemplo.ao', 'password' => 'segredo123']);
        $this->assertTrue(auth()->check());
        $this->assertRedirect($response, '/painel', 'intended page');

        $this->assertRedirect($this->get('/entrar'), '/painel', 'logged-in users skip the login page');
    }

    public function test_password_reset(): void
    {
        $this->register();
        $this->post('/sair');

        $response = $this->post('/recuperar-palavra-passe', ['email' => 'ana@exemplo.ao']);
        $this->assertRedirect($response, '/recuperar-palavra-passe');
        $sameAnswer = $this->get('/recuperar-palavra-passe')->getBody();
        $this->assertStringContainsString('Se o email estiver registado', $sameAnswer);

        $link = $this->linkInLastEmail();
        $this->assertStringStartsWith('/redefinir-palavra-passe?token=', $link);
        $this->assertStringContainsString('name="token"', $this->get($link)->getBody());

        parse_str((string) parse_url($link, PHP_URL_QUERY), $query);
        $done = $this->post('/redefinir-palavra-passe', [
            'token' => $query['token'], 'email' => $query['email'], 'password' => 'nova-senha-1', 'password_confirmation' => 'nova-senha-1',
        ]);
        $this->assertRedirect($done, '/entrar');

        $this->post('/entrar', ['email' => 'ana@exemplo.ao', 'password' => 'nova-senha-1']);
        $this->assertTrue(auth()->check());
        $this->post('/sair');

        // Single use.
        $again = $this->post('/redefinir-palavra-passe', [
            'token' => $query['token'], 'email' => $query['email'], 'password' => 'outra-senha-2', 'password_confirmation' => 'outra-senha-2',
        ]);
        $this->assertRedirect($again, '/recuperar-palavra-passe');
    }

    public function test_unknown_email_gets_the_same_message_and_no_email(): void
    {
        $this->post('/recuperar-palavra-passe', ['email' => 'ninguem@exemplo.ao']);

        $this->assertStringContainsString('Se o email estiver registado', $this->get('/recuperar-palavra-passe')->getBody());
        $this->assertSame([], $this->emails());
    }

    public function test_english_texts_with_app_locale_en(): void
    {
        putenv('APP_LOCALE=en');
        $_ENV['APP_LOCALE'] = $_SERVER['APP_LOCALE'] = 'en';
        try {
            $page = $this->get('/entrar')->getBody();
            $this->assertStringContainsString('Forgot your password?', $page);
            $this->assertStringContainsString('lang="en"', $page);
        } finally {
            putenv('APP_LOCALE');
            unset($_ENV['APP_LOCALE'], $_SERVER['APP_LOCALE']);
        }
    }

    public function test_every_text_exists_in_both_languages(): void
    {
        $pt = require dirname(__DIR__, 2) . '/lang/pt.php';
        $en = require dirname(__DIR__, 2) . '/lang/en.php';
        $this->assertSame(array_keys($pt), array_keys($en));

        $used = [];
        foreach ([...glob(dirname(__DIR__, 2) . '/views/{*,*/*}.lte', GLOB_BRACE) ?: [], ...glob(dirname(__DIR__, 2) . '/app/Controllers/{*,*/*}.php', GLOB_BRACE) ?: []] as $file) {
            preg_match_all("/traduzir\\('([a-z0-9_.]+)'/", (string) file_get_contents($file), $m);
            array_push($used, ...$m[1]);
        }
        foreach (array_unique($used) as $key) {
            $this->assertArrayHasKey($key, $pt, $key);
        }
    }

    public function test_login_attempts_are_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/entrar', ['email' => 'x@exemplo.ao', 'password' => 'errada']);
        }

        $this->assertSame(429, $this->post('/entrar', ['email' => 'x@exemplo.ao', 'password' => 'errada'])->getStatusCode());
    }

    /** Só as páginas com formulários abrem sessão: quem só lê (e os crawlers) não recebe ficheiro nem cookie. */
    public function test_so_as_paginas_com_formulario_criam_token_csrf(): void
    {
        $this->get('/');
        $this->assertNull($this->session->get('_csrf_token'));

        $this->get('/entrar');
        $this->assertNotNull($this->session->get('_csrf_token'));
    }
}

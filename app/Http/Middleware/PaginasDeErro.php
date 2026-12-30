<?php

namespace App\Http\Middleware;

use App\Exceptions\Handler;
use Luany\Core\Http\Request;
use Luany\Core\Http\Response;
use Luany\Core\Middleware\MiddlewareInterface;

/**
 * Dá o aspeto da aplicação às respostas de erro que são só uma frase, como
 * as de outros middleware: formulário expirado (419), link inválido (403),
 * demasiados pedidos (429). Uma frase da aplicação aparece na página. O
 * JSON, o HTML e os outros tipos de resposta ficam como estão.
 */
class PaginasDeErro implements MiddlewareInterface
{
    public function handle(Request $request, callable $next): Response
    {
        $resposta = $next($request);
        $codigo   = $resposta->getStatusCode();
        $texto    = $resposta->getBody();

        if (!in_array($codigo, [403, 419, 429], true) || $request->expectsJson() || str_contains($texto, '<')) {
            return $resposta;
        }

        $tipo = array_change_key_case($resposta->getHeaders())['content-type'] ?? 'text/html';
        // O limite de pedidos responde em text/plain.
        if (!str_starts_with(strtolower($tipo), 'text/html') && !Handler::doFramework($texto)) {
            return $resposta;
        }
        foreach (array_keys($resposta->getHeaders()) as $nome) {
            if (strtolower($nome) === 'content-type') {
                $resposta->withoutHeader($nome);
            }
        }

        return $resposta
            ->body(Handler::pagina($codigo, html_entity_decode($texto, ENT_QUOTES | ENT_HTML5, 'UTF-8')))
            ->header('Content-Type', 'text/html; charset=UTF-8');
    }
}

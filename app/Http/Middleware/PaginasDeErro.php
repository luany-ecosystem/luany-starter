<?php

namespace App\Http\Middleware;

use App\Exceptions\Handler;
use Luany\Core\Http\Request;
use Luany\Core\Http\Response;
use Luany\Core\Middleware\MiddlewareInterface;

/**
 * Dá o aspeto da aplicação às respostas de outros middleware que são só uma
 * frase: formulário expirado (419), link inválido (403), demasiados pedidos
 * (429). O JSON e as páginas HTML ficam como estão.
 */
class PaginasDeErro implements MiddlewareInterface
{
    public function handle(Request $request, callable $next): Response
    {
        $resposta = $next($request);

        if (!in_array($resposta->getStatusCode(), [403, 419, 429], true) || $request->expectsJson() || str_contains($resposta->getBody(), '<')) {
            return $resposta;
        }
        foreach (array_keys($resposta->getHeaders()) as $nome) {
            if (strtolower($nome) === 'content-type') {
                if (str_contains(strtolower($resposta->getHeaders()[$nome]), 'json')) {
                    return $resposta;
                }
                $resposta->withoutHeader($nome);
            }
        }

        return $resposta->body(Handler::pagina($resposta->getStatusCode()))->header('Content-Type', 'text/html; charset=UTF-8');
    }
}

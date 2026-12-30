<?php

namespace App\Exceptions;

use Luany\Core\Http\Response;
use Luany\Framework\Exceptions\Handler as BaseHandler;
use Luany\Framework\Exceptions\HttpException;

/**
 * Os erros com o aspeto da aplicação: views/errors/erro.lte, com os textos
 * de lang/ (erro.404.titulo, erro.404.texto…). Em desenvolvimento, os erros
 * do servidor mostram a página de depuração do framework.
 */
class Handler extends BaseHandler
{
    /** Textos do framework, que dão lugar aos de lang/; http.* são as suas traduções. */
    private const TEXTOS_DO_FRAMEWORK = [
        'This action is not allowed.'            => 'http.action',
        'This link is not valid or has expired.' => 'http.link',
        'Invalid or expired link.'               => 'http.link',
        'CSRF token mismatch.'                   => 'http.csrf',
        'Too Many Requests'                      => 'http.429',
    ];

    public function render(\Throwable $e): Response
    {
        $codigo = $this->statusCodeFor($e);

        if ($codigo >= 500 && $this->debug) {
            return parent::render($e);
        }

        return Response::make(self::pagina($codigo, $e instanceof HttpException ? $e->getMessage() : ''), $codigo)
            ->withHeaders($this->headersFor($e));
    }

    /** @param string $mensagem a que a aplicação escreveu, como em abort(404, 'Produto esgotado'): fica no lugar do texto geral */
    public static function pagina(int $codigo, string $mensagem = ''): string
    {
        $chave = in_array($codigo, [403, 404, 419, 429], true) ? "erro.{$codigo}" : ($codigo >= 500 ? 'erro.500' : 'erro.outro');
        $geral = $mensagem === '' || $mensagem === (new HttpException($codigo))->getMessage() || self::doFramework($mensagem);

        return vista('errors.erro', [
            'codigo' => $codigo,
            'titulo' => traduzir("{$chave}.titulo"),
            'texto'  => $geral || $codigo >= 500 ? traduzir("{$chave}.texto") : $mensagem,
        ]);
    }

    public static function doFramework(string $texto): bool
    {
        return isset(self::TEXTOS_DO_FRAMEWORK[$texto]) || in_array($texto, array_map(traduzir(...), self::TEXTOS_DO_FRAMEWORK), true);
    }
}

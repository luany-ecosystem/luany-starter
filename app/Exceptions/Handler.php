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
    public function render(\Throwable $e): Response
    {
        $codigo = $this->statusCodeFor($e);

        if ($codigo >= 500 && $this->debug) {
            return parent::render($e);
        }

        return Response::make(self::pagina($codigo, $e instanceof HttpException ? $e->getMessage() : ''), $codigo)
            ->withHeaders($this->headersFor($e));
    }

    /** @param string $mensagem a de abort(404, 'Produto esgotado'), que fica no lugar do texto geral */
    public static function pagina(int $codigo, string $mensagem = ''): string
    {
        $chave = in_array($codigo, [403, 404, 419, 429], true) ? "erro.{$codigo}" : ($codigo >= 500 ? 'erro.500' : 'erro.outro');
        $geral = in_array($mensagem, ['', (new HttpException($codigo))->getMessage(), 'This action is not allowed.', 'This link is not valid or has expired.'], true);

        return vista('errors.erro', [
            'codigo' => $codigo,
            'titulo' => traduzir("{$chave}.titulo"),
            'texto'  => $geral || $codigo >= 500 ? traduzir("{$chave}.texto") : $mensagem,
        ]);
    }
}

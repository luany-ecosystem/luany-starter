<?php

namespace App\Controllers;

/**
 * Controller
 *
 * Base class for all application controllers.
 * Shared controller behaviour (comEmailNormalizado).
 *
 * Extend to add helpers used across all controllers:
 *   - authorize()
 *   - validate()
 *   - dispatch()
 *
 * IMPORTANT: do NOT add middleware here.
 * Middleware belongs on the route or in the Kernel:
 *
 *   Route::get('/dashboard', [DashboardController::class, 'index'])
 *       ->middleware(AuthMiddleware::class);
 */
abstract class Controller
{
    /**
     * O corpo do pedido com o email em minúsculas e sem espaços, antes de
     * validar: «Ana@Exemplo.ao» e «ana@exemplo.ao» são a mesma conta — no
     * registo (regra unico), na entrada e na recuperação da palavra-passe.
     *
     * @return array<string, mixed>
     */
    protected function comEmailNormalizado(\Luany\Core\Http\Request $requisicao): array
    {
        $corpo = $requisicao->body();
        if (isset($corpo['email']) && is_string($corpo['email'])) {
            $corpo['email'] = strtolower(trim($corpo['email']));
        }

        return $corpo;
    }
}
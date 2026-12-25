<?php

namespace App\Modules\Asistente\Http\Middleware;

use App\Modules\Asistente\Services\PreguntasFrecuentesAsistente;
use App\Modules\Asistente\Services\MenuPreguntasAsistente;
use Closure;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Límites de OTIA:
 * - Con `faq_id` (respuesta local, sin IA) corre solo un límite por minuto aparte: no gasta el tope diario.
 * - Con texto libre aplica `asistente-mensajes`; si se agotó el tope diario responde con éxito y las
 *   preguntas frecuentes en lugar de un 429. El límite por minuto sigue devolviendo 429.
 */
final class LimitarMensajesAsistente
{
    public function __construct(private readonly MenuPreguntasAsistente $menu)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $limiter = $request->filled('faq_id') ? 'asistente-faq' : 'asistente-mensajes';

        try {
            return app(ThrottleRequests::class)->handle($request, $next, $limiter);
        } catch (ThrottleRequestsException $exception) {
            if ($limiter === 'asistente-mensajes' && $this->alcanzoLimiteDiario($request)) {
                return response()->json([
                    'success' => true,
                    'data' => [
                        'answer' => PreguntasFrecuentesAsistente::FALLBACK,
                        'menu' => $this->menu->listarTemasPrincipales(),
                    ],
                    'message' => 'Respuesta de respaldo.',
                ])->header('Cache-Control', 'no-store');
            }

            throw $exception;
        }
    }

    private function alcanzoLimiteDiario(Request $request): bool
    {
        $who = $request->user() ? 'u:'.$request->user()->getAuthIdentifier() : 'ip:'.$request->ip();
        $max = max(1, (int) config('services.asistente.limite_diario', 100));

        return RateLimiter::tooManyAttempts(md5('asistente-mensajes'.'asistente-dia:'.$who), $max);
    }
}

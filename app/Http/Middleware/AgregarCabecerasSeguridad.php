<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cabeceras de seguridad globales (hallazgos T050).
 * La CSP se emite en modo real (T082) y limita los scripts al mismo origen; nunca permite
 * 'unsafe-inline', 'unsafe-eval' ni comodines.
 */
class AgregarCabecerasSeguridad
{
    public const CSP = "default-src 'self'; "
        ."script-src 'self'; "
        ."style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; "
        ."font-src 'self' https://fonts.gstatic.com data:; "
        ."img-src 'self' data: blob:; "
        ."connect-src 'self'; "
        ."media-src 'self'; "
        ."object-src 'none'; "
        ."base-uri 'self'; "
        ."form-action 'self' https://accounts.google.com; "
        ."frame-ancestors 'none'";

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $cabeceras = $response->headers;

        $cabeceras->set('X-Content-Type-Options', 'nosniff');
        $cabeceras->set('X-Frame-Options', 'DENY');
        $cabeceras->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $cabeceras->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=()');
        $cabeceras->set('Content-Security-Policy', $this->armarPoliticaContenido());
        $cabeceras->remove('Content-Security-Policy-Report-Only');

        if ($request->isSecure()) {
            $cabeceras->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        } else {
            $cabeceras->remove('Strict-Transport-Security');
        }

        return $response;
    }

    /** Con Culqi apagado la política es exactamente self::CSP. */
    private function armarPoliticaContenido(): string
    {
        if (! config('payments.culqi_enabled')) {
            return self::CSP;
        }

        // Solo se agregan los orígenes de Culqi.
        $origenesCulqi = (array) config('payments.culqi.csp');

        $politica = [];
        foreach (explode('; ', self::CSP) as $regla) {
            [$directiva, $valor] = explode(' ', $regla, 2);
            $politica[$directiva] = $valor;
        }

        foreach ($origenesCulqi as $directiva => $origenes) {
            // Solo orígenes https concretos: nada de comodines sueltos ni texto que abra otra directiva.
            $origenes = preg_grep('#^https://(\*\.)?[a-z0-9-]+(\.[a-z0-9-]+)+(:\d+)?$#Di', $origenes);
            if ($origenes !== []) {
                $politica[$directiva] = ($politica[$directiva] ?? "'self'").' '.implode(' ', $origenes);
            }
        }

        return implode('; ', array_map(
            fn (string $directiva, string $valor): string => "$directiva $valor",
            array_keys($politica),
            $politica,
        ));
    }
}

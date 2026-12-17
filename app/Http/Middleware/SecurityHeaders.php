<?php

namespace App\Http\Middleware;

use App\Support\PaymentProvider;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cabeceras de seguridad globales (hallazgos T050).
 * La CSP se emite en modo real (T082). Las vistas de login y registro tienen un <script> en línea,
 * por eso script-src conserva 'unsafe-inline'; nunca se permite 'unsafe-eval' ni comodines.
 */
class SecurityHeaders
{
    public const CSP = "default-src 'self'; "
        ."script-src 'self' 'unsafe-inline'; "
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
        $headers = $response->headers;

        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('X-Frame-Options', 'DENY');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=()');
        $headers->set('Content-Security-Policy', $this->contentSecurityPolicy());
        $headers->remove('Content-Security-Policy-Report-Only');

        if ($request->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        } else {
            $headers->remove('Strict-Transport-Security');
        }

        return $response;
    }

    /** Con Pay-me apagado la política es exactamente self::CSP. */
    private function contentSecurityPolicy(): string
    {
        if (! PaymentProvider::enabled()) {
            return self::CSP;
        }

        // Solo se agregan los orígenes del proveedor activo.
        if (PaymentProvider::active() === 'culqi') {
            $extra = (array) config('payments.culqi.csp');
        } else {
            $origin = (string) config('payments.payme.environments.'.config('payments.payme.env').'.flex_origin');
            $extra = ['script-src' => [$origin], 'style-src' => [$origin]];
            foreach ((array) config('payments.payme.csp') as $directive => $sources) {
                $extra[$directive] = array_merge($extra[$directive] ?? [], $sources);
            }
        }

        $policy = [];
        foreach (explode('; ', self::CSP) as $part) {
            [$directive, $value] = explode(' ', $part, 2);
            $policy[$directive] = $value;
        }

        foreach ($extra as $directive => $sources) {
            // Solo orígenes https concretos: nada de comodines sueltos ni texto que abra otra directiva.
            $sources = preg_grep('#^https://(\*\.)?[a-z0-9-]+(\.[a-z0-9-]+)+(:\d+)?$#Di', $sources);
            if ($sources !== []) {
                $policy[$directive] = ($policy[$directive] ?? "'self'").' '.implode(' ', $sources);
            }
        }

        return implode('; ', array_map(
            fn (string $directive, string $value): string => "$directive $value",
            array_keys($policy),
            $policy,
        ));
    }
}

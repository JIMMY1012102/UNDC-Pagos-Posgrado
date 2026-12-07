<?php

namespace App\Modules\Pagos\Contracts;

use App\Modules\Pagos\Data\NotificationReference;
use App\Modules\Pagos\Data\PaymentSession;
use App\Modules\Pagos\Data\PaymentSessionRequest;

/**
 * Pasarela con formulario embebido: credencial de un solo uso para el navegador, notificaciones
 * firmadas sobre el cuerpo crudo y datos de facturación faltantes completados por el adaptador.
 */
interface EmbeddedCheckoutGateway extends PaymentGateway
{
    /** Vuelve a abrir el formulario de un intento existente sin crear otra operación. */
    public function refreshSession(PaymentSessionRequest $request, string $sessionReference): PaymentSession;

    /** La firma se calcula sobre el cuerpo tal como llegó, nunca sobre el arreglo reinterpretado. */
    public function parseRawNotification(string $rawBody, array $headers): ?NotificationReference;
}

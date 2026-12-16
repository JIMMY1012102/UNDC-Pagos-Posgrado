<?php

namespace App\Modules\Pagos\Contracts;

use App\Modules\Pagos\Data\NotificationReference;
use App\Modules\Pagos\Data\PaymentSession;
use App\Modules\Pagos\Data\PaymentSessionRequest;

/**
 * ──────────────────────────────────────────────────────────────────────
 * Reglas extra para pasarelas con formulario dentro de la tienda
 * Archivo: EmbeddedCheckoutGateway.php
 * ──────────────────────────────────────────────────────────────────────
 * Algunas pasarelas, como Pay-me Flex, muestran el formulario de tarjeta dentro de
 * nuestra página. Además de las reglas generales (PaymentGateway), deben:
 * 1. Poder reabrir el formulario de un pago ya iniciado, sin crear otra operación.
 * 2. Leer los avisos tal como llegaron, porque la firma digital se calcula sobre
 *    el texto original y cualquier cambio la invalida.
 * 3. Completar con valores por defecto los datos del comprador que falten.
 */
interface EmbeddedCheckoutGateway extends PaymentGateway
{
    /** Vuelve a abrir el formulario de un pago ya iniciado, con el mismo número de operación. */
    public function refreshSession(PaymentSessionRequest $request, string $sessionReference): PaymentSession;

    /** Lee el aviso desde el texto original: la firma se comprueba sobre ese texto, sin transformarlo. */
    public function parseRawNotification(string $rawBody, array $headers): ?NotificationReference;
}

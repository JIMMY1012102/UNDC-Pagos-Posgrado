<?php

namespace App\Modules\Pagos\Services;

use App\Modules\Pagos\Contracts\PaymentGateway;
use App\Modules\Pagos\Data\NotificationReference;
use App\Modules\Pagos\Data\PaymentSession;
use App\Modules\Pagos\Data\PaymentSessionRequest;
use App\Modules\Pagos\Data\ProviderStatusResult;
use App\Modules\Pagos\Exceptions\PaymentGatewayUnavailable;

/**
 * ──────────────────────────────────────────────────────────────────────
 * Pasarela de reemplazo cuando el cobro está apagado
 * Archivo: UnavailablePaymentGateway.php
 * ──────────────────────────────────────────────────────────────────────
 * Mientras Pay-me no esté activado, el sistema usa esta pasarela «de mentira».
 * No cobra nada: si alguien intenta pagar, responde que no hay pasarela configurada,
 * y los avisos que lleguen se ignoran. Así nunca se cobra por accidente.
 */
final class UnavailablePaymentGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'unavailable';
    }

    public function createSession(PaymentSessionRequest $request): PaymentSession
    {
        throw new PaymentGatewayUnavailable('No hay pasarela de pago configurada.');
    }

    public function queryStatus(string $sessionReference): ProviderStatusResult
    {
        throw new PaymentGatewayUnavailable('No hay pasarela de pago configurada.');
    }

    public function parseNotification(array $payload, array $headers): ?NotificationReference
    {
        return null;
    }
}

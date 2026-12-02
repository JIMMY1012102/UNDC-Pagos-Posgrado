<?php

namespace App\Modules\Pagos\Contracts;

use App\Modules\Pagos\Data\NotificationReference;
use App\Modules\Pagos\Data\PaymentSession;
use App\Modules\Pagos\Data\PaymentSessionRequest;
use App\Modules\Pagos\Data\ProviderStatusResult;

interface PaymentGateway
{
    /** Identificador corto del proveedor guardado en `proveedor` (p. ej. "payme"). */
    public function name(): string;

    public function createSession(PaymentSessionRequest $request): PaymentSession;

    /** Consulta servidor-servidor: única fuente válida del estado de un cobro. Cada adaptador traduce los estados de su proveedor a TransactionStatus. Lo que no reconozca lo devuelve como Uncertain. */
    public function queryStatus(string $sessionReference): ProviderStatusResult;

    /** Interpreta una notificación entrante; nunca decide si el pago está acreditado. */
    public function parseNotification(array $payload, array $headers): ?NotificationReference;
}

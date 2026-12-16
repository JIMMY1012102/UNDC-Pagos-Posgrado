<?php

namespace App\Modules\Pagos\Contracts;

use App\Modules\Pagos\Data\NotificationReference;
use App\Modules\Pagos\Data\PaymentSession;
use App\Modules\Pagos\Data\PaymentSessionRequest;
use App\Modules\Pagos\Data\ProviderStatusResult;

/**
 * ──────────────────────────────────────────────────────────────────────
 * Reglas que debe cumplir toda pasarela de pago
 * Archivo: PaymentGateway.php
 * ──────────────────────────────────────────────────────────────────────
 * Es un «contrato»: dice QUÉ debe saber hacer cualquier pasarela (Pay-me u otra),
 * sin decir CÓMO. Gracias a esto, cambiar de pasarela no obliga a tocar el resto.
 * Toda pasarela debe:
 * 1. Decir su nombre.
 * 2. Preparar un cobro (createSession).
 * 3. Consultar cómo quedó un cobro (queryStatus).
 * 4. Leer los avisos que envía (parseNotification).
 */
interface PaymentGateway
{
    /** Nombre corto de la pasarela, que se guarda en la columna `proveedor` (por ejemplo, "payme"). */
    public function name(): string;

    // Prepara el cobro y devuelve lo necesario para que el navegador abra el formulario.
    public function createSession(PaymentSessionRequest $request): PaymentSession;

    /**
     * Pregunta a la pasarela, de servidor a servidor, cómo quedó un cobro.
     * Es la única fuente válida para saber si se pagó. Cada pasarela traduce sus estados
     * a TransactionStatus, y lo que no reconozca lo devuelve como Uncertain (incierto).
     */
    public function queryStatus(string $sessionReference): ProviderStatusResult;

    /** Lee un aviso que llega de la pasarela. Nunca decide por sí solo si el pedido está pagado. */
    public function parseNotification(array $payload, array $headers): ?NotificationReference;
}

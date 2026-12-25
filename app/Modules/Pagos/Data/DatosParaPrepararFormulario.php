<?php

namespace App\Modules\Pagos\Data;

/**
 * ──────────────────────────────────────────────────────────────────────
 * Solicitud para abrir el pago
 * Archivo: DatosParaPrepararFormulario.php
 * ──────────────────────────────────────────────────────────────────────
 * Paquete con todo lo que la pasarela necesita para preparar un cobro:
 * - orderCode   → código del pedido (UNDC-...).
 * - attemptKey  → clave del intento, para no duplicarlo si se reintenta.
 * - amountCents → monto en céntimos, como número entero (S/ 50.20 → 5020),
 *                 para evitar errores de redondeo.
 * - currency    → moneda, por ejemplo PEN.
 * - buyer       → datos del comprador: nombre, correo, teléfono y dirección.
 */
final readonly class DatosParaPrepararFormulario
{
    /** @param array{names:string, surnames:string, email:string, phone_country_code:string, phone:string, address_line_1:string, address_line_2:?string, city:string, region:string, country:string} $buyer */
    public function __construct(
        public string $orderCode,
        public string $attemptKey,
        public int $amountCents,
        public string $currency,
        public array $buyer,
    ) {}
}

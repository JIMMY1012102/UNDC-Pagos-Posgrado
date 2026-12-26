<?php

namespace App\Modules\Pagos\Data;

/**
 * ──────────────────────────────────────────────────────────────────────
 * Solicitud para abrir el pago
 * Archivo: DatosParaPrepararFormulario.php
 * ──────────────────────────────────────────────────────────────────────
 * Paquete con todo lo que la pasarela necesita para preparar un cobro:
 * - codigoPedido   → código del pedido (UNDC-...).
 * - claveDelIntento  → clave del intento, para no duplicarlo si se reintenta.
 * - montoCentimos → monto en céntimos, como número entero (S/ 50.20 → 5020),
 *                 para evitar errores de redondeo.
 * - moneda    → moneda, por ejemplo PEN.
 * - comprador       → datos del comprador: nombre, correo, teléfono y dirección.
 */
final readonly class DatosParaPrepararFormulario
{
    /** @param array{names:string, surnames:string, email:string, phone_country_code:string, phone:string, address_line_1:string, address_line_2:?string, city:string, region:string, country:string} $comprador */
    public function __construct(
        public string $codigoPedido,
        public string $claveDelIntento,
        public int $montoCentimos,
        public string $moneda,
        public array $comprador,
    ) {}
}

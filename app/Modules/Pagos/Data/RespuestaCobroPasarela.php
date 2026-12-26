<?php

namespace App\Modules\Pagos\Data;

use App\Modules\Pagos\Enums\EstadoCobroPasarela;

/**
 * ──────────────────────────────────────────────────────────────────────
 * Respuesta oficial de la pasarela sobre un cobro
 * Archivo: RespuestaCobroPasarela.php
 * ──────────────────────────────────────────────────────────────────────
 * Resultado de consultar a la pasarela, servidor a servidor, cómo quedó un cobro.
 * Es la ÚNICA fuente de verdad para dar un pedido por pagado.
 * - estadoCobro               → estado traducido a nuestro idioma (EstadoCobroPasarela).
 * - estadoOriginalPasarela     → estado tal como lo escribió la pasarela (AUTORIZADO, DENEGADO...).
 * - referenciaTransaccion → número de transacción de la pasarela.
 * - montoCentimos/moneda → monto y moneda que la pasarela dice haber cobrado.
 * - huellaRespuesta       → huella de la respuesta, como evidencia sin guardarla entera.
 */
final readonly class RespuestaCobroPasarela
{
    public function __construct(
        public EstadoCobroPasarela $estadoCobro,
        public string $estadoOriginalPasarela,
        public ?string $referenciaTransaccion,
        public ?int $montoCentimos,
        public ?string $moneda,
        public string $huellaRespuesta,
    ) {}
}

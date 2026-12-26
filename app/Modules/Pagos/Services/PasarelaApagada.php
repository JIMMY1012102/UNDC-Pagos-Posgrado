<?php

namespace App\Modules\Pagos\Services;

use App\Modules\Pagos\Contracts\PasarelaPago;
use App\Modules\Pagos\Data\DatosAvisoPasarela;
use App\Modules\Pagos\Data\FormularioPagoListo;
use App\Modules\Pagos\Data\DatosParaPrepararFormulario;
use App\Modules\Pagos\Data\RespuestaCobroPasarela;
use App\Modules\Pagos\Exceptions\PasarelaNoDisponible;

/**
 * ──────────────────────────────────────────────────────────────────────
 * Pasarela de reemplazo cuando el cobro está apagado
 * Archivo: PasarelaApagada.php
 * ──────────────────────────────────────────────────────────────────────
 * Mientras Culqi no esté activado, el sistema usa esta pasarela «de mentira».
 * No cobra nada: si alguien intenta pagar, responde que no hay pasarela configurada,
 * y los avisos que lleguen se ignoran. Así nunca se cobra por accidente.
 */
final class PasarelaApagada implements PasarelaPago
{
    public function nombrePasarela(): string
    {
        return 'unavailable';
    }

    public function armarFormulario(DatosParaPrepararFormulario $datosDelPago): FormularioPagoListo
    {
        throw new PasarelaNoDisponible('No hay pasarela de pago configurada.');
    }

    public function consultarCobro(string $referenciaPago): RespuestaCobroPasarela
    {
        throw new PasarelaNoDisponible('No hay pasarela de pago configurada.');
    }

    public function leerAviso(array $datosDelAviso, array $cabeceras): ?DatosAvisoPasarela
    {
        return null;
    }
}

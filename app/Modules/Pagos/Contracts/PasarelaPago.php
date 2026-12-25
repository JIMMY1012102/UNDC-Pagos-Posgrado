<?php

namespace App\Modules\Pagos\Contracts;

use App\Modules\Pagos\Data\DatosAvisoPasarela;
use App\Modules\Pagos\Data\FormularioPagoListo;
use App\Modules\Pagos\Data\DatosParaPrepararFormulario;
use App\Modules\Pagos\Data\RespuestaCobroPasarela;

/**
 * ──────────────────────────────────────────────────────────────────────
 * Reglas que debe cumplir toda pasarela de pago
 * Archivo: PasarelaPago.php
 * ──────────────────────────────────────────────────────────────────────
 * Es un «contrato»: dice QUÉ debe saber hacer cualquier pasarela (Culqi u otra),
 * sin decir CÓMO. Gracias a esto, cambiar de pasarela no obliga a tocar el resto.
 * Toda pasarela debe:
 * 1. Decir su nombre.
 * 2. Preparar un cobro (createSession).
 * 3. Consultar cómo quedó un cobro (queryStatus).
 * 4. Leer los avisos que envía (parseNotification).
 */
interface PasarelaPago
{
    /** Nombre corto de la pasarela, que se guarda en la columna `proveedor` (por ejemplo, "culqi"). */
    public function nombrePasarela(): string;

    // Prepara el cobro y devuelve lo necesario para que el navegador abra el formulario.
    public function armarFormulario(DatosParaPrepararFormulario $request): FormularioPagoListo;

    /**
     * Pregunta a la pasarela, de servidor a servidor, cómo quedó un cobro.
     * Es la única fuente válida para saber si se pagó. Cada pasarela traduce sus estados
     * a EstadoCobroPasarela, y lo que no reconozca lo devuelve como Uncertain (incierto).
     */
    public function consultarCobro(string $sessionReference): RespuestaCobroPasarela;

    /** Lee un aviso que llega de la pasarela. Nunca decide por sí solo si el pedido está pagado. */
    public function leerAviso(array $payload, array $headers): ?DatosAvisoPasarela;
}

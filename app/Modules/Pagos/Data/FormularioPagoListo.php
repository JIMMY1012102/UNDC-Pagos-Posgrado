<?php

namespace App\Modules\Pagos\Data;

/**
 * ──────────────────────────────────────────────────────────────────────
 * Formulario de pago listo para abrir
 * Archivo: FormularioPagoListo.php
 * ──────────────────────────────────────────────────────────────────────
 * Lo que devuelve la pasarela al preparar un cobro:
 * - referenciaPago → número de operación del intento.
 * - datosFormulario     → lo que el navegador necesita para mostrar el formulario
 *                      (datos del cobro y direcciones de la librería de la pasarela).
 * Nunca contiene claves secretas.
 */
final readonly class FormularioPagoListo
{
    /** @param array<string, mixed> $datosFormulario Datos no sensibles que el navegador necesita para abrir la pasarela. */
    public function __construct(public string $referenciaPago, public array $datosFormulario) {}
}

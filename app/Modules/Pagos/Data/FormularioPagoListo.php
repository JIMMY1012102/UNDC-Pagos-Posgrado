<?php

namespace App\Modules\Pagos\Data;

/**
 * ──────────────────────────────────────────────────────────────────────
 * Formulario de pago listo para abrir
 * Archivo: FormularioPagoListo.php
 * ──────────────────────────────────────────────────────────────────────
 * Lo que devuelve la pasarela al preparar un cobro:
 * - sessionReference → número de operación del intento.
 * - checkoutData     → lo que el navegador necesita para mostrar el formulario
 *                      (datos del cobro y direcciones de la librería de la pasarela).
 * Nunca contiene claves secretas.
 */
final readonly class FormularioPagoListo
{
    /** @param array<string, mixed> $checkoutData Datos no sensibles que el navegador necesita para abrir la pasarela. */
    public function __construct(public string $sessionReference, public array $checkoutData) {}
}

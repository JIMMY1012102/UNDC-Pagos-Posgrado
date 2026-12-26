<?php

namespace App\Modules\Pagos\Http\Controllers;

use App\Modules\Pagos\Services\CrearCargoEnCulqi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * ──────────────────────────────────────────────────────────────────────
 * Cobro con Culqi: recibe el token del navegador
 * Archivo: CrearCargoEnCulqiController.php
 * ──────────────────────────────────────────────────────────────────────
 * Valida lo que manda el navegador (token, huella del dispositivo y datos 3DS) y deja el
 * resto a CrearCargoEnCulqi. El monto NO se acepta del navegador.
 * Respuestas: 200 (verificado), 202 (falta 3DS), 402 (tarjeta rechazada),
 * 404/409 (intento inválido), 422 (datos mal formados), 503 (apagado o resultado desconocido).
 */
final class CrearCargoEnCulqiController
{
    public function crearCargo(Request $request, string $codigoPedido, CrearCargoEnCulqi $crearCargoEnCulqi): JsonResponse
    {
        $datosValidados = $request->validate([
            'attempt_id' => ['required', 'integer', 'min:1'],
            'token_id' => ['required', 'string', 'regex:/^(tkn|ype)_(test|live)_[A-Za-z0-9]+$/D'],
            'device_fingerprint_id' => ['nullable', 'string', 'max:100'],
            'authentication_3ds' => ['nullable', 'array'],
            'authentication_3ds.eci' => ['nullable', 'string', 'max:200'],
            'authentication_3ds.xid' => ['nullable', 'string', 'max:200'],
            'authentication_3ds.cavv' => ['nullable', 'string', 'max:200'],
            'authentication_3ds.protocolVersion' => ['nullable', 'string', 'max:200'],
            'authentication_3ds.directoryServerTransactionId' => ['nullable', 'string', 'max:200'],
        ]);

        $resultadoCargo = $crearCargoEnCulqi->crearCargo((int) $request->user()->getAuthIdentifier(), $codigoPedido, $datosValidados);

        return response()->json($resultadoCargo['body'], $resultadoCargo['status'])->header('Cache-Control', 'no-store');
    }
}

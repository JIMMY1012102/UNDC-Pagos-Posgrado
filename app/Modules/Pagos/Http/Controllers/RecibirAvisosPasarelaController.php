<?php

namespace App\Modules\Pagos\Http\Controllers;

use App\Modules\Pagos\Contracts\PasarelaPago;
use App\Modules\Pagos\Services\RegistrarAvisoYConfirmarPago;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * ──────────────────────────────────────────────────────────────────────
 * Buzón de avisos de la pasarela
 * Archivo: RecibirAvisosPasarelaController.php
 * ──────────────────────────────────────────────────────────────────────
 * Recibe los avisos de pago de la pasarela, de servidor a servidor.
 * Funciona como un recepcionista: abre el sobre, comprueba que el sello (la firma
 * digital) sea auténtico y lo pasa a RegistrarAvisoYConfirmarPago.
 * Reglas que respeta:
 * - Responde HTTP 200 solo a un aviso repetido; 202 en los demás casos.
 * - El aviso no basta para dar por pagado un pedido: siempre se confirma consultando.
 */
final class RecibirAvisosPasarelaController
{
    public function recibirAviso(
        Request $request,
        string $nombrePasarela,
        PasarelaPago $pasarelaPago,
        RegistrarAvisoYConfirmarPago $registrarAvisoYConfirmarPago,
    ): JsonResponse {
        // 1. Solo se atiende si el cobro está activo y el aviso es del proveedor configurado.
        if (! config('payments.culqi_enabled') || $nombrePasarela !== $pasarelaPago->nombrePasarela()) {
            return response()->json(['message' => 'No encontrado.'], 404);
        }

        // Culqi no firma sus avisos: no hay webhook en esta fase. Se confirma recepción sin acreditar nada.
        if ($pasarelaPago->nombrePasarela() === 'culqi') {
            return response()->json(['status' => 'ignored'], 202);
        }

        // 2. Leer el aviso.
        $cuerpoOriginal = $request->getContent();
        $aviso = $pasarelaPago->leerAviso($request->all(), $request->headers->all());

        if ($aviso === null) {
            return response()->json(['status' => 'invalid'], 400);
        }

        // 3. Firma inválida: no se registra ni se acredita nada; solo queda en el log.
        //    Así, si después llega el aviso legítimo con la misma clave, sí se procesa.
        if (! $aviso->firmaValida) {
            Log::warning('Notificación de pago con firma inválida.', [
                'proveedor' => $nombrePasarela,
                'payload_digest' => hash('sha256', $cuerpoOriginal),
            ]);

            return response()->json(['status' => 'rejected'], 202);
        }

        // 4. Procesar el aviso válido.
        $estadoAviso = $registrarAvisoYConfirmarPago->registrarAvisoYConfirmarPago($nombrePasarela, $aviso, $cuerpoOriginal, reintentaSinTerminar: false);

        // 5. Responder.
        return response()->json(['status' => $estadoAviso], $this->elegirCodigoHttp($estadoAviso));
    }

    private function elegirCodigoHttp(string $estadoAviso): int
    {
        return $estadoAviso === 'duplicate' ? 200 : 202;
    }
}

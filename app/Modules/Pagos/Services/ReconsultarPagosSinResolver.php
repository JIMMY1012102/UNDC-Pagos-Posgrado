<?php

namespace App\Modules\Pagos\Services;

use Illuminate\Support\Facades\DB;

/**
 * ──────────────────────────────────────────────────────────────────────
 * Revisión periódica de pagos sin resolver
 * Archivo: ReconsultarPagosSinResolver.php
 * ──────────────────────────────────────────────────────────────────────
 * Es como revisar la bandeja de pendientes al final del día.
 * Busca intentos de pago que siguen abiertos después de un tiempo (30 minutos por
 * defecto) y le pregunta a la pasarela cómo quedaron. Sirve, por ejemplo, cuando el
 * aviso de la pasarela no llegó. Devuelve un conteo de lo revisado.
 */
final class ReconsultarPagosSinResolver
{
    public function __construct(private readonly ConsultarCobroEnPasarela $consultarCobroEnPasarela) {}

    public function reconsultarPagos(): array
    {
        // Contadores del resultado: verificados, inciertos y consultas que fallaron.
        $conteo = ['verified' => 0, 'uncertain' => 0, 'failed_queries' => 0];
        $fechaLimite = now()->subMinutes((int) config('payments.attempt_reconcile_after_minutes', 30));

        // Intentos abiertos o inciertos más antiguos que el límite, de 100 en 100.
        DB::table('tienda_intentos_pago')
            ->whereIn('estado', ['initiated', 'pending_verification', 'uncertain'])
            ->where('iniciado_en', '<', $fechaLimite)
            ->orderBy('id')
            ->chunkById(100, function ($intentosPago) use (&$conteo): void {
                foreach ($intentosPago as $intentoPago) {
                    // Sin número de operación no hay nada que consultar: queda como incierto.
                    if ($intentoPago->referencia_sesion_proveedor === null) {
                        if ($intentoPago->estado !== 'uncertain') {
                            DB::table('tienda_intentos_pago')->where('id', $intentoPago->id)->update([
                                'estado' => 'uncertain',
                                'updated_at' => now(),
                            ]);
                        }

                        $conteo['uncertain']++;

                        continue;
                    }

                    // Con número de operación, se consulta a la pasarela y se actualiza el pago.
                    $resultadoConsulta = $this->consultarCobroEnPasarela->consultarCobroYActualizarPago((int) $intentoPago->id, 'reconciliation');

                    if ($resultadoConsulta['result'] === 'no_charge') {
                        // Culqi sin cargo: no es una verificación; la clave solo aparece si hubo alguno.
                        $conteo['no_charge'] = ($conteo['no_charge'] ?? 0) + 1;
                    } elseif ($resultadoConsulta['result'] === 'query_failed') {
                        $conteo['failed_queries']++;
                    } else {
                        $conteo['verified']++;
                    }
                }
            });

        return $conteo;
    }
}

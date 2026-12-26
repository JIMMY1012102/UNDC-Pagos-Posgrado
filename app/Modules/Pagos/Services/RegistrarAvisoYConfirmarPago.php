<?php

namespace App\Modules\Pagos\Services;

use App\Modules\Pagos\Data\DatosAvisoPasarela;
use Illuminate\Support\Facades\DB;

/**
 * ──────────────────────────────────────────────────────────────────────
 * Tramitador de avisos de pago
 * Archivo: RegistrarAvisoYConfirmarPago.php
 * ──────────────────────────────────────────────────────────────────────
 * Procesa un aviso de la pasarela que YA tiene la firma comprobada.
 * Es como el archivador: registra el aviso, lo relaciona con su intento de pago
 * y pide confirmar el cobro con la pasarela.
 * Reglas de la pasarela que se respetan aquí:
 * - Un mismo aviso puede llegar varias veces: se registra una sola vez (clave del evento).
 * - El aviso no es la fuente de verdad: el pago se confirma consultando (ConsultarCobroEnPasarela).
 * - Si no se pudo terminar, se devuelve un estado que pide a la pasarela reintentar.
 */
final class RegistrarAvisoYConfirmarPago
{
    // Estados del aviso en tienda_eventos_notificacion_pago.
    private const RECEIVED = 'received';
    private const PROCESSED = 'processed';
    private const FAILED = 'failed';
    private const REJECTED = 'rejected';

    public function __construct(private readonly ConsultarCobroEnPasarela $consultarCobroEnPasarela) {}

    /**
     * @param  bool  $reintentaSinTerminar  true si el proveedor reintenta los avisos no terminados (Culqi no los reintenta)
     * @return 'duplicate'|'rejected'|'processed'|'failed'
     */
    public function registrarAvisoYConfirmarPago(string $nombrePasarela, DatosAvisoPasarela $aviso, string $cuerpoOriginal, bool $reintentaSinTerminar): string
    {
        // 1. ¿A qué intento de pago corresponde?
        $idIntentoPago = $this->buscarIntentoDePago($nombrePasarela, $aviso->referenciaPago);

        // 2. Registrar el aviso una sola vez. Si ya existía, solo se repite si quedó sin terminar.
        if (! $this->registrarAvisoUnaVez($nombrePasarela, $aviso, $idIntentoPago, $cuerpoOriginal)
            && ! ($reintentaSinTerminar && $this->avisoQuedoSinTerminar($nombrePasarela, $aviso->claveAviso))) {
            return 'duplicate';
        }

        // 3. Aviso de un intento que no conocemos: se rechaza y queda anotado.
        if ($idIntentoPago === null) {
            $this->anotarResultadoAviso($nombrePasarela, $aviso->claveAviso, self::REJECTED, 'unknown_session');

            return self::REJECTED;
        }

        // 4. Guardar el número de transacción: la consulta a la pasarela lo necesita.
        if ($aviso->referenciaTransaccion !== null) {
            $this->guardarNumeroTransaccion($idIntentoPago, $aviso->referenciaTransaccion);
        }

        // 5. Confirmar el pago consultando a la pasarela (servidor a servidor).
        $resultado = $this->consultarCobroEnPasarela->consultarCobroYActualizarPago($idIntentoPago, 'notification')['result'];
        $resultadosSinTerminar = $reintentaSinTerminar ? ['query_failed', 'busy'] : ['query_failed'];
        $estadoAviso = in_array($resultado, $resultadosSinTerminar, true) ? self::FAILED : self::PROCESSED;

        $this->anotarResultadoAviso($nombrePasarela, $aviso->claveAviso, $estadoAviso, $estadoAviso === self::FAILED ? 'query_failed' : null);

        return $estadoAviso;
    }

    /**
     * Busca el intento de pago que corresponde al número de operación del aviso.
     */
    private function buscarIntentoDePago(string $nombrePasarela, ?string $referenciaPago): ?int
    {
        if ($referenciaPago === null) {
            return null;
        }

        $idIntentoPago = DB::table('tienda_intentos_pago')
            ->where('proveedor', $nombrePasarela)
            ->where('referencia_sesion_proveedor', $referenciaPago)
            ->value('id');

        return $idIntentoPago === null ? null : (int) $idIntentoPago;
    }

    /** true si el aviso es nuevo; false si esa clave ya estaba registrada. */
    private function registrarAvisoUnaVez(string $nombrePasarela, DatosAvisoPasarela $aviso, ?int $idIntentoPago, string $cuerpoOriginal): bool
    {
        $ahora = now();

        return DB::table('tienda_eventos_notificacion_pago')->insertOrIgnore([
            'proveedor' => $nombrePasarela,
            'clave_evento' => $aviso->claveAviso,
            'intento_pago_id' => $idIntentoPago,
            'estado_procesamiento' => self::RECEIVED,
            'firma_valida' => $aviso->firmaValida,
            // Solo una huella del contenido: no se guarda el aviso completo.
            'payload_digest' => hash('sha256', $cuerpoOriginal),
            'recibido_en' => $ahora,
            'created_at' => $ahora,
            'updated_at' => $ahora,
        ]) > 0;
    }

    /**
     * ¿El aviso ya registrado quedó a medias (recibido o con fallo)? Entonces se puede volver a procesar.
     */
    private function avisoQuedoSinTerminar(string $nombrePasarela, string $claveAviso): bool
    {
        return in_array($this->buscarAviso($nombrePasarela, $claveAviso)->value('estado_procesamiento'), [self::RECEIVED, self::FAILED], true);
    }

    /**
     * Anota cómo terminó el aviso: procesado, fallido o rechazado, y por qué.
     */
    private function anotarResultadoAviso(string $nombrePasarela, string $claveAviso, string $estadoAviso, ?string $motivo): void
    {
        $this->buscarAviso($nombrePasarela, $claveAviso)->update([
            'estado_procesamiento' => $estadoAviso,
            'motivo_fallo' => $motivo,
            'procesado_en' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Consulta base para ubicar un aviso por proveedor y clave.
     */
    private function buscarAviso(string $nombrePasarela, string $claveAviso): \Illuminate\Database\Query\Builder
    {
        return DB::table('tienda_eventos_notificacion_pago')
            ->where('proveedor', $nombrePasarela)
            ->where('clave_evento', $claveAviso);
    }

    /**
     * Guarda el número de transacción de la pasarela en el intento, porque la consulta lo necesita.
     * Solo se llama con avisos de firma válida, para que nadie pueda colar un número falso.
     */
    private function guardarNumeroTransaccion(int $idIntentoPago, string $referenciaTransaccion): void
    {
        DB::transaction(function () use ($idIntentoPago, $referenciaTransaccion): void {
            $intentoPago = DB::table('tienda_intentos_pago')->where('id', $idIntentoPago)->lockForUpdate()->first();
            $metadatos = json_decode((string) $intentoPago?->metadatos_no_sensibles, true) ?: [];
            $metadatos['transaction_reference'] = $referenciaTransaccion;

            DB::table('tienda_intentos_pago')->where('id', $idIntentoPago)->update([
                'metadatos_no_sensibles' => json_encode($metadatos),
                'updated_at' => now(),
            ]);
        });
    }
}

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

    public function __construct(private readonly ConsultarCobroEnPasarela $verifier) {}

    /**
     * @param  bool  $retriesUnfinished  true si el proveedor reintenta los avisos no terminados (Culqi no los reintenta)
     * @return 'duplicate'|'rejected'|'processed'|'failed'
     */
    public function registrarAvisoYConfirmarPago(string $provider, DatosAvisoPasarela $ref, string $rawBody, bool $retriesUnfinished): string
    {
        // 1. ¿A qué intento de pago corresponde?
        $attemptId = $this->buscarIntentoDePago($provider, $ref->sessionReference);

        // 2. Registrar el aviso una sola vez. Si ya existía, solo se repite si quedó sin terminar.
        if (! $this->registrarAvisoUnaVez($provider, $ref, $attemptId, $rawBody)
            && ! ($retriesUnfinished && $this->avisoQuedoSinTerminar($provider, $ref->eventKey))) {
            return 'duplicate';
        }

        // 3. Aviso de un intento que no conocemos: se rechaza y queda anotado.
        if ($attemptId === null) {
            $this->anotarResultadoAviso($provider, $ref->eventKey, self::REJECTED, 'unknown_session');

            return self::REJECTED;
        }

        // 4. Guardar el número de transacción: la consulta a la pasarela lo necesita.
        if ($ref->transactionReference !== null) {
            $this->guardarNumeroTransaccion($attemptId, $ref->transactionReference);
        }

        // 5. Confirmar el pago consultando a la pasarela (servidor a servidor).
        $result = $this->verifier->consultarCobroYActualizarPago($attemptId, 'notification')['result'];
        $unfinished = $retriesUnfinished ? ['query_failed', 'busy'] : ['query_failed'];
        $state = in_array($result, $unfinished, true) ? self::FAILED : self::PROCESSED;

        $this->anotarResultadoAviso($provider, $ref->eventKey, $state, $state === self::FAILED ? 'query_failed' : null);

        return $state;
    }

    /**
     * Busca el intento de pago que corresponde al número de operación del aviso.
     */
    private function buscarIntentoDePago(string $provider, ?string $sessionReference): ?int
    {
        if ($sessionReference === null) {
            return null;
        }

        $id = DB::table('tienda_intentos_pago')
            ->where('proveedor', $provider)
            ->where('referencia_sesion_proveedor', $sessionReference)
            ->value('id');

        return $id === null ? null : (int) $id;
    }

    /** true si el aviso es nuevo; false si esa clave ya estaba registrada. */
    private function registrarAvisoUnaVez(string $provider, DatosAvisoPasarela $ref, ?int $attemptId, string $rawBody): bool
    {
        $now = now();

        return DB::table('tienda_eventos_notificacion_pago')->insertOrIgnore([
            'proveedor' => $provider,
            'clave_evento' => $ref->eventKey,
            'intento_pago_id' => $attemptId,
            'estado_procesamiento' => self::RECEIVED,
            'firma_valida' => $ref->signatureValid,
            // Solo una huella del contenido: no se guarda el aviso completo.
            'payload_digest' => hash('sha256', $rawBody),
            'recibido_en' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]) > 0;
    }

    /**
     * ¿El aviso ya registrado quedó a medias (recibido o con fallo)? Entonces se puede volver a procesar.
     */
    private function avisoQuedoSinTerminar(string $provider, string $eventKey): bool
    {
        return in_array($this->buscarAviso($provider, $eventKey)->value('estado_procesamiento'), [self::RECEIVED, self::FAILED], true);
    }

    /**
     * Anota cómo terminó el aviso: procesado, fallido o rechazado, y por qué.
     */
    private function anotarResultadoAviso(string $provider, string $eventKey, string $state, ?string $reason): void
    {
        $this->buscarAviso($provider, $eventKey)->update([
            'estado_procesamiento' => $state,
            'motivo_fallo' => $reason,
            'procesado_en' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Consulta base para ubicar un aviso por proveedor y clave.
     */
    private function buscarAviso(string $provider, string $eventKey): \Illuminate\Database\Query\Builder
    {
        return DB::table('tienda_eventos_notificacion_pago')
            ->where('proveedor', $provider)
            ->where('clave_evento', $eventKey);
    }

    /**
     * Guarda el número de transacción de la pasarela en el intento, porque la consulta lo necesita.
     * Solo se llama con avisos de firma válida, para que nadie pueda colar un número falso.
     */
    private function guardarNumeroTransaccion(int $attemptId, string $transactionReference): void
    {
        DB::transaction(function () use ($attemptId, $transactionReference): void {
            $attempt = DB::table('tienda_intentos_pago')->where('id', $attemptId)->lockForUpdate()->first();
            $metadata = json_decode((string) $attempt?->metadatos_no_sensibles, true) ?: [];
            $metadata['transaction_reference'] = $transactionReference;

            DB::table('tienda_intentos_pago')->where('id', $attemptId)->update([
                'metadatos_no_sensibles' => json_encode($metadata),
                'updated_at' => now(),
            ]);
        });
    }
}

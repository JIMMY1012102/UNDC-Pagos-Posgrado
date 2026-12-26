<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Registro de auditoría de acciones sensibles en tienda_eventos_auditoria.
 * El contexto solo admite claves técnicas (sin datos personales).
 */
final class RegistrarAuditoria
{
    public const ORDER_CREATED = 'pedido.creado';
    public const ORDER_STATUS_CHANGED = 'pedido.estado_cambiado';
    public const PAYMENT_CREDITED = 'pago.acreditado';
    public const RECEIPT_ISSUED = 'constancia.emitida';

    private const SAFE_KEYS = ['estado_anterior', 'estado_nuevo', 'transaccion_pago_id', 'pedido_id', 'origen'];

    public function anotarEvento(string $nombreEvento, string $tipoSujeto, int $idSujeto, ?int $idUsuarioActor = null, array $contexto = []): void
    {
        $clavesNoPermitidas = array_diff(array_keys($contexto), self::SAFE_KEYS);
        if ($clavesNoPermitidas !== []) {
            throw new InvalidArgumentException('Clave de auditoría no permitida: '.implode(', ', $clavesNoPermitidas));
        }

        DB::table('tienda_eventos_auditoria')->insert([
            'usuario_comprador_actor_id' => $idUsuarioActor,
            'nombre_evento' => $nombreEvento,
            'tipo_sujeto' => $tipoSujeto,
            'sujeto_id' => $idSujeto,
            'contexto_seguro' => $contexto === [] ? null : json_encode($contexto),
            'ocurrido_en' => now(),
        ]);
    }

    /** Un registro por sujeto: útil para eventos que se repiten al consultar (constancia). */
    public function anotarEventoUnaVez(string $nombreEvento, string $tipoSujeto, int $idSujeto, ?int $idUsuarioActor = null, array $contexto = []): void
    {
        $yaEstaAnotado = DB::table('tienda_eventos_auditoria')->where('nombre_evento', $nombreEvento)
            ->where('tipo_sujeto', $tipoSujeto)->where('sujeto_id', $idSujeto)->exists();
        if (! $yaEstaAnotado) {
            $this->anotarEvento($nombreEvento, $tipoSujeto, $idSujeto, $idUsuarioActor, $contexto);
        }
    }
}

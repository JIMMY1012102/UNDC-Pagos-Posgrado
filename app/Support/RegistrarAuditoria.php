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

    public function anotarEvento(string $event, string $subjectType, int $subjectId, ?int $actorUserId = null, array $context = []): void
    {
        $unsafe = array_diff(array_keys($context), self::SAFE_KEYS);
        if ($unsafe !== []) {
            throw new InvalidArgumentException('Clave de auditoría no permitida: '.implode(', ', $unsafe));
        }

        DB::table('tienda_eventos_auditoria')->insert([
            'usuario_comprador_actor_id' => $actorUserId,
            'nombre_evento' => $event,
            'tipo_sujeto' => $subjectType,
            'sujeto_id' => $subjectId,
            'contexto_seguro' => $context === [] ? null : json_encode($context),
            'ocurrido_en' => now(),
        ]);
    }

    /** Un registro por sujeto: útil para eventos que se repiten al consultar (constancia). */
    public function anotarEventoUnaVez(string $event, string $subjectType, int $subjectId, ?int $actorUserId = null, array $context = []): void
    {
        $exists = DB::table('tienda_eventos_auditoria')->where('nombre_evento', $event)
            ->where('tipo_sujeto', $subjectType)->where('sujeto_id', $subjectId)->exists();
        if (! $exists) {
            $this->anotarEvento($event, $subjectType, $subjectId, $actorUserId, $context);
        }
    }
}

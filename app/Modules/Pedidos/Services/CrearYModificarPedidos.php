<?php

namespace App\Modules\Pedidos\Services;

use App\Modules\Catalogo\Contracts\PreciosOficiales;
use App\Modules\Catalogo\Contracts\NombresYPreciosCatalogo;
use App\Modules\Pagos\Contracts\PagosDelPedido;
use App\Modules\Pedidos\Queries\BuscarCarritoActivo;
use App\Support\RegistrarAuditoria;
use App\Modules\Usuarios\Services\GuardarPerfilComprador;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Cotiza, crea, modifica y lista pedidos, y vence los caducados. */
final class CrearYModificarPedidos
{
    public function __construct(private readonly PreciosOficiales $preciosOficiales, private readonly GuardarPerfilComprador $guardarPerfilComprador, private readonly PagosDelPedido $pagosDelPedido, private readonly AgregarYQuitarDelCarrito $agregarYQuitarDelCarrito, private readonly NombresYPreciosCatalogo $nombresYPreciosCatalogo, private readonly RegistrarAuditoria $registrarAuditoria) {}

    public function cotizarCarrito(int $idUsuario, int $idCarrito): array
    {
        $carrito = BuscarCarritoActivo::consultarCarritosActivos()->where('id', $idCarrito)->where('usuario_id', $idUsuario)->first();
        abort_unless($carrito, 404);
        $filasCarrito = DB::table('tienda_detalles_carrito')->where('carrito_id', $idCarrito)->orderBy('id')->get();
        $conceptosCotizados = []; $totalCentimos = 0;
        foreach ($filasCarrito as $filaCarrito) {
            $conceptoCotizado = $filaCarrito->beneficiario_id === null ? $this->preciosOficiales->calcularPrecioDeConcepto((int) $filaCarrito->concepto_catalogo_id, (int) $filaCarrito->cantidad) : null;
            if (! $conceptoCotizado) {
                throw ValidationException::withMessages(['tariff' => 'Uno o más conceptos no tienen un importe oficial válido o requieren validación académica. No se generó el pedido.']);
            }
            $totalCentimos += $conceptoCotizado['total_cents'];
            $conceptosCotizados[] = $conceptoCotizado;
        }
        if (! $conceptosCotizados || count($conceptosCotizados) > 50 || $totalCentimos > 99999999999999) {
            throw ValidationException::withMessages(['cart' => 'El carrito está vacío o supera el límite permitido.']);
        }
        return ['items' => $conceptosCotizados, 'total_cents' => $totalCentimos];
    }

    public static function convertirCentimosATexto(int $centimos): string
    {
        return intdiv($centimos, 100).'.'.str_pad((string) ($centimos % 100), 2, '0', STR_PAD_LEFT);
    }

    public function crearPedido(int $idUsuario, int $idCarrito): array
    {
        return DB::transaction(function () use ($idUsuario, $idCarrito): array {
            // Serializar doble clic/reintentos sobre el mismo carrito.
            $carrito = DB::table('tienda_carritos')->where('id', $idCarrito)->where('usuario_id', $idUsuario)->lockForUpdate()->first();
            abort_unless($carrito, 404);
            $pedidoYaCreado = DB::table('tienda_pedidos')->where('carrito_id', $idCarrito)->where('usuario_id', $idUsuario)->first();
            if ($pedidoYaCreado) {
                return $this->verPedido($idUsuario, $pedidoYaCreado->codigo);
            }
            if (! $this->guardarPerfilComprador->tienePerfilCompleto($idUsuario)) {
                throw ValidationException::withMessages(['profile' => 'Completa tus datos antes de generar el pedido.']);
            }
            $cobroEnLineaActivo = $this->nombresYPreciosCatalogo->consultarSiCobroEnLineaEstaActivo()['checkout_enabled'];
            if ($cobroEnLineaActivo && ! $this->guardarPerfilComprador->tieneDatosParaPagar($idUsuario)) {
                throw ValidationException::withMessages(['profile' => 'Para continuar con el pago, completa tu dirección y teléfono (incluido el código de país) en tu perfil.']);
            }
            $cotizacion = $this->cotizarCarrito($idUsuario, $idCarrito);
            $perfil = $this->guardarPerfilComprador->buscarPerfil($idUsuario);
            $correo = $perfil['contact_email'] ?: DB::table('users')->where('id', $idUsuario)->value('email');
            $ahora = now();
            $codigoPedido = 'UNDC-'.Str::upper((string) Str::ulid());
            $idPedido = DB::table('tienda_pedidos')->insertGetId([
                'codigo' => $codigoPedido, 'usuario_id' => $idUsuario, 'carrito_id' => $idCarrito,
                'estado' => 'pending', 'moneda' => 'PEN', 'monto_total' => self::convertirCentimosATexto($cotizacion['total_cents']),
                'comprador_nombres' => $perfil['first_names'], 'comprador_apellidos' => $perfil['last_names'],
                'comprador_tipo_documento' => $perfil['document_type'], 'comprador_numero_documento' => $perfil['document_number'],
                'comprador_correo' => $correo, 'comprador_telefono' => $perfil['phone'],
                'comprador_codigo_pais_telefono' => $perfil['phone_country_code'] ?? null,
                'comprador_direccion_linea_1' => $perfil['line_1'] ?? null,
                'comprador_direccion_linea_2' => $perfil['line_2'] ?? null,
                'comprador_direccion_ciudad' => $perfil['city'] ?? null,
                'comprador_direccion_region' => $perfil['state'] ?? null,
                'comprador_direccion_pais' => $perfil['country'] ?? null,
                'vence_en' => $ahora->copy()->addHours(24), 'created_at' => $ahora, 'updated_at' => $ahora,
            ]);
            foreach ($cotizacion['items'] as $conceptoCotizado) {
                DB::table('tienda_detalles_pedido')->insert([
                    'pedido_id' => $idPedido, 'concepto_catalogo_id' => $conceptoCotizado['catalog_item_id'],
                    'legacy_concept_id' => $conceptoCotizado['legacy_concept_id'], 'legacy_office_id' => $conceptoCotizado['legacy_office_id'],
                    'beneficiario_id' => null,
                    'codigo_concepto' => $conceptoCotizado['concept_code'], 'concepto_nombre' => $conceptoCotizado['concept_name'],
                    'cantidad' => $conceptoCotizado['quantity'], 'monto_unitario' => self::convertirCentimosATexto($conceptoCotizado['unit_cents']),
                    'monto_total' => self::convertirCentimosATexto($conceptoCotizado['total_cents']),
                    'beneficiario_nombres' => $perfil['first_names'], 'beneficiario_apellidos' => $perfil['last_names'],
                    'beneficiario_tipo_documento' => $perfil['document_type'], 'beneficiario_numero_documento' => $perfil['document_number'],
                    'created_at' => $ahora, 'updated_at' => $ahora,
                ]);
            }
            DB::table('tienda_historial_estados_pedido')->insert([
                'pedido_id' => $idPedido, 'usuario_actor_id' => $idUsuario, 'estado_nuevo' => 'pending',
                'motivo' => 'Pedido generado con importes oficiales verificados. No acredita pago ni inicia trámite académico.', 'ocurrido_en' => $ahora,
            ]);
            DB::table('tienda_carritos')->where('id', $idCarrito)->update(['estado' => 'converted', 'updated_at' => $ahora]);
            $this->registrarAuditoria->anotarEvento(RegistrarAuditoria::ORDER_CREATED, 'pedido', (int) $idPedido, $idUsuario, ['estado_nuevo' => 'pending']);
            return $this->verPedido($idUsuario, $codigoPedido);
        });
    }

    /** Replace an unpaid order with an editable cart; keep its original snapshot. */
    public function modificarPedido(int $idUsuario, string $codigoPedido, ?string $tokenCarrito = null): array
    {
        if ($tokenCarrito !== null) {
            $carrito = $this->agregarYQuitarDelCarrito->buscarCarrito($tokenCarrito);
            abort_if(($carrito['items_count'] ?? 0) > 0, 409, 'Ya tienes otra selección en tu carrito. Revísala antes de modificar este pedido.');
        }

        return DB::transaction(function () use ($idUsuario, $codigoPedido): array {
            // Serialize replacements for the same buyer; preserve create() lock order.
            DB::table('users')->where('id', $idUsuario)->lockForUpdate()->first();
            $pedidoEncontrado = DB::table('tienda_pedidos')->where('usuario_id', $idUsuario)->where('codigo', $codigoPedido)->first();
            abort_unless($pedidoEncontrado, 404);
            DB::table('tienda_carritos')->where('id', $pedidoEncontrado->carrito_id)->lockForUpdate()->first();
            $pedido = DB::table('tienda_pedidos')->where('id', $pedidoEncontrado->id)->lockForUpdate()->first();

            if ($pedido->estado === 'cancelled') {
                $cambioDeEstado = DB::table('tienda_historial_estados_pedido')->where('pedido_id', $pedido->id)
                    ->where('estado_nuevo', 'cancelled')->latest('id')->first();
                $contexto = $cambioDeEstado ? json_decode($cambioDeEstado->contexto ?? '{}', true) : [];
                $accion = $contexto['action'] ?? null;
                if ($accion === 'modify_order') {
                    $carrito = BuscarCarritoActivo::consultarCarritosActivos()->where('id', $contexto['replacement_cart_id'] ?? 0)
                        ->where('usuario_id', $idUsuario)->first();
                    if ($carrito) {
                        return ['cart_id' => (int) $carrito->id];
                    }
                }
                abort(409, 'Este pedido ya no se puede modificar.');
            }

            abort_unless($pedido->estado === 'pending' && $pedido->pagado_en === null && $pedido->confirmado_en === null
                && ($pedido->vence_en === null || now()->lt($pedido->vence_en))
                && $this->pagosDelPedido->sePuedeModificar((int) $pedido->id), 409,
                'Solo puedes modificar un pedido pendiente, vigente y sin pagos iniciados.');

            // Do not overwrite another selection that the buyer has already started.
            $tieneOtraSeleccion = BuscarCarritoActivo::consultarCarritosActivos()->where('usuario_id', $idUsuario)
                ->whereExists(fn ($q) => $q->selectRaw('1')->from('tienda_detalles_carrito')
                    ->whereColumn('carrito_id', 'tienda_carritos.id'))->exists();
            abort_if($tieneOtraSeleccion, 409, 'Ya tienes otra selección en tu carrito. Revísala antes de modificar este pedido.');

            DB::table('tienda_carritos')->where('usuario_id', $idUsuario)->where('estado', 'active')
                ->update(['estado' => 'expired', 'updated_at' => now()]);
            $ahora = now();
            $idCarrito = DB::table('tienda_carritos')->insertGetId([
                'usuario_id' => $idUsuario, 'token_hash' => null, 'estado' => 'active', 'moneda' => $pedido->moneda,
                'vence_en' => $ahora->copy()->addDay(), 'created_at' => $ahora, 'updated_at' => $ahora,
            ]);
            $filasPedido = DB::table('tienda_detalles_pedido')->where('pedido_id', $pedido->id)->orderBy('id')->get();
            foreach ($filasPedido as $filaPedido) {
                DB::table('tienda_detalles_carrito')->insert([
                    'carrito_id' => $idCarrito, 'concepto_catalogo_id' => $filaPedido->concepto_catalogo_id,
                    'beneficiario_id' => $filaPedido->beneficiario_id, 'cantidad' => $filaPedido->cantidad,
                    'created_at' => $ahora, 'updated_at' => $ahora,
                ]);
            }
            DB::table('tienda_pedidos')->where('id', $pedido->id)->update([
                'estado' => 'cancelled', 'cancelado_en' => $ahora, 'updated_at' => $ahora,
            ]);
            DB::table('tienda_historial_estados_pedido')->insert([
                'pedido_id' => $pedido->id, 'usuario_actor_id' => $idUsuario, 'estado_anterior' => 'pending', 'estado_nuevo' => 'cancelled',
                'motivo' => 'El comprador volvió al carrito para modificar su selección. Se generará un nuevo pedido al confirmar.',
                'contexto' => json_encode(['action' => 'modify_order', 'replacement_cart_id' => $idCarrito]), 'ocurrido_en' => $ahora,
            ]);
            $this->registrarAuditoria->anotarEvento(RegistrarAuditoria::ORDER_STATUS_CHANGED, 'pedido', (int) $pedido->id, $idUsuario,
                ['estado_anterior' => 'pending', 'estado_nuevo' => 'cancelled']);

            return ['cart_id' => $idCarrito];
        }, 3);
    }

    public function verPedido(int $idUsuario, string $codigoPedido): array
    {
        $pedido = DB::table('tienda_pedidos')->where('usuario_id', $idUsuario)->where('codigo', $codigoPedido)->first();
        abort_unless($pedido, 404);
        return $this->armarDatosDelPedido($pedido);
    }

    private function armarDatosDelPedido(object $pedido, ?array $conceptosDelPedido = null, ?array $historial = null, ?bool $sePuedeModificar = null, ?bool $tienePagoSinResolver = null): array
    {
        $estaVencido = $pedido->estado === 'pending' && $pedido->pagado_en === null && $pedido->confirmado_en === null
            && $pedido->vence_en !== null && now()->gte($pedido->vence_en);
        $estadoVisible = $estaVencido
            ? (($tienePagoSinResolver ?? $this->pagosDelPedido->tienePagoSinResolver((int) $pedido->id)) ? 'payment_in_review' : 'expired')
            : $pedido->estado;

        return [
            'code' => $pedido->codigo, 'status' => $estadoVisible, 'currency' => $pedido->moneda,
            'total_amount' => $pedido->monto_total, 'created_at' => $pedido->created_at, 'expires_at' => $pedido->vence_en,
            'paid_at' => $pedido->pagado_en, 'buyer_name' => $pedido->comprador_nombres.' '.$pedido->comprador_apellidos,
            'buyer_email' => $pedido->comprador_correo, 'payment_provider' => 'culqi', 'payment_enabled' => $this->nombresYPreciosCatalogo->consultarSiCobroEnLineaEstaActivo()['checkout_enabled'] && $estadoVisible === 'pending' && $pedido->pagado_en === null && ($pedido->vence_en === null || now()->lt($pedido->vence_en)),
            'can_modify' => $estadoVisible === 'pending' && $pedido->pagado_en === null && $pedido->confirmado_en === null
                && ($sePuedeModificar ?? $this->pagosDelPedido->sePuedeModificar((int) $pedido->id)),
            'items' => $conceptosDelPedido ?? $this->buscarDetallesDePedidos([$pedido->id])->map(fn ($filaPedido) => $this->armarDatosDelDetalle($filaPedido))->all(),
            'history' => $historial ?? DB::table('tienda_historial_estados_pedido')->where('pedido_id', $pedido->id)->orderBy('id')
                ->get(['estado_nuevo as to_status', 'motivo as reason', 'ocurrido_en as occurred_at'])->all(),
        ];
    }

    /** Líneas del pedido; catalog_item_id sale en la misma consulta (null si el concepto ya no está publicado). */
    private function buscarDetallesDePedidos(array $idsPedidos): \Illuminate\Support\Collection
    {
        $consultaConceptoPublicado = fn (string $condicion) => DB::table('tienda_conceptos_catalogo as c')->selectRaw('min(c.id)')
            ->where('c.esta_publicado', true)->whereRaw($condicion);
        return DB::table('tienda_detalles_pedido as d')->whereIn('d.pedido_id', $idsPedidos)->orderBy('d.id')
            ->select('d.pedido_id', 'd.concepto_nombre', 'd.codigo_concepto', 'd.cantidad', 'd.monto_unitario', 'd.monto_total')
            ->selectRaw('coalesce(('.$consultaConceptoPublicado('c.id = d.concepto_catalogo_id')->toSql().'), ('.$consultaConceptoPublicado('c.legacy_concept_id = d.legacy_concept_id')->toSql().')) as catalog_item_id', [true, true])
            ->get();
    }

    private function armarDatosDelDetalle(object $filaPedido): object
    {
        return (object) ['catalog_item_id' => $filaPedido->catalog_item_id === null ? null : (int) $filaPedido->catalog_item_id, 'concept_name' => $filaPedido->concepto_nombre,
            'concept_code' => $filaPedido->codigo_concepto, 'quantity' => $filaPedido->cantidad, 'unit_amount' => $filaPedido->monto_unitario, 'total_amount' => $filaPedido->monto_total];
    }

    public function listarPedidos(int $idUsuario, int $pagina): array
    {
        $pagina = max(1, $pagina);
        $pedidos = DB::table('tienda_pedidos')->where('usuario_id', $idUsuario)->latest('id')
            ->offset(($pagina - 1) * 10)->limit(11)->get();
        $hayMasPedidos = $pedidos->count() > 10;
        $pedidos = $pedidos->take(10);
        $idsPedidos = $pedidos->pluck('id')->all();
        $filasPorPedido = $this->buscarDetallesDePedidos($idsPedidos)->groupBy('pedido_id')->map(fn ($filasDelPedido) => $filasDelPedido->map(fn ($filaPedido) => $this->armarDatosDelDetalle($filaPedido))->all());
        $historialPorPedido = DB::table('tienda_historial_estados_pedido')->whereIn('pedido_id', $idsPedidos)->orderBy('id')
            ->get(['pedido_id', 'estado_nuevo as to_status', 'motivo as reason', 'ocurrido_en as occurred_at'])->groupBy('pedido_id');
        $idsConAlgunPago = $this->pagosDelPedido->listarPedidosConAlgunPago($idsPedidos);
        $idsPendientesVencidos = $pedidos->filter(fn ($pedido) => $pedido->estado === 'pending'
            && $pedido->pagado_en === null && $pedido->confirmado_en === null
            && $pedido->vence_en !== null && now()->gte($pedido->vence_en))->pluck('id')->all();
        $idsConPagoSinResolver = $this->pagosDelPedido->listarPedidosConPagoSinResolver($idsPendientesVencidos);
        return ['items' => $pedidos->map(fn ($pedido) => $this->armarDatosDelPedido($pedido,
            $filasPorPedido->get($pedido->id, []),
            ($historialPorPedido->get($pedido->id) ?? collect())->map(fn ($cambioDeEstado) => (object) ['to_status' => $cambioDeEstado->to_status, 'reason' => $cambioDeEstado->reason, 'occurred_at' => $cambioDeEstado->occurred_at])->all(),
            ! in_array($pedido->id, $idsConAlgunPago), in_array($pedido->id, $idsConPagoSinResolver)))->all(), 'page' => $pagina, 'has_more' => $hayMasPedidos];
    }

    /** Bounded transactions preserve one immutable event per expiry. */
    public function vencerPedidosCaducados(?int $idUsuario = null): int
    {
        $totalVencidos = 0;
        do {
            $vencidosEnEstaVuelta = DB::transaction(function () use ($idUsuario): int {
                $ahora = now();
                $query = DB::table('tienda_pedidos')->where('estado', 'pending')->whereNull('pagado_en')->whereNull('confirmado_en')
                    ->when($idUsuario !== null, fn ($q) => $q->where('usuario_id', $idUsuario))
                    ->where('vence_en', '<=', $ahora);
                $idsPedidos = $this->pagosDelPedido->excluirPedidosConPagoSinResolver($query)
                    ->orderBy('id')->limit(200)->lockForUpdate()->pluck('id');
                if ($idsPedidos->isEmpty()) return 0;
                DB::table('tienda_pedidos')->whereIn('id', $idsPedidos)->update(['estado' => 'expired', 'updated_at' => $ahora]);
                DB::table('tienda_historial_estados_pedido')->insert($idsPedidos->map(fn ($idPedido) => [
                    'pedido_id' => $idPedido, 'estado_anterior' => 'pending', 'estado_nuevo' => 'expired',
                    'motivo' => 'Venció el plazo del pedido sin confirmación de pago.', 'ocurrido_en' => $ahora,
                ])->all());
                foreach ($idsPedidos as $idPedido) {
                    $this->registrarAuditoria->anotarEvento(RegistrarAuditoria::ORDER_STATUS_CHANGED, 'pedido', (int) $idPedido, null,
                        ['estado_anterior' => 'pending', 'estado_nuevo' => 'expired', 'origen' => 'vencimiento']);
                }
                return $idsPedidos->count();
            }, 3);
            $totalVencidos += $vencidosEnEstaVuelta;
        } while ($vencidosEnEstaVuelta === 200);
        return $totalVencidos;
    }

}

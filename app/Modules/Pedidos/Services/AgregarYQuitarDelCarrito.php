<?php

namespace App\Modules\Pedidos\Services;

use App\Modules\Catalogo\Contracts\DisponibilidadConcepto;
use App\Modules\Catalogo\Contracts\NombresYPreciosCatalogo;
use App\Modules\Pedidos\Exceptions\ConceptoNoDisponible;
use App\Modules\Pedidos\Exceptions\LimiteCantidadSuperado;
use App\Modules\Pedidos\Queries\BuscarCarritoActivo;
use Illuminate\Support\Facades\DB;

/** Crea el carrito, agrega y quita conceptos, lo une a la cuenta y vence los caducados. */
final class AgregarYQuitarDelCarrito
{
    private const MAX_QUANTITY = 20;

    public function __construct(private readonly DisponibilidadConcepto $disponibilidadConcepto, private readonly NombresYPreciosCatalogo $nombresYPreciosCatalogo) {}


    /**
     * Anonymous carts are identified by a cryptographically random bearer token.
     * Only the SHA-256 digest is stored; possession of the token is required for access.
     *
     * @return array{token:string, cart:array<string,mixed>}
     */
    public function crearCarrito(): array
    {
        $token = bin2hex(random_bytes(32));
        $idCarrito = DB::table('tienda_carritos')->insertGetId([
            'token_hash' => hash('sha256', $token),
            'estado' => 'active',
            'moneda' => 'PEN',
            'vence_en' => now()->addDay(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return ['token' => $token, 'cart' => $this->armarDatosDelCarrito((int) $idCarrito)];
    }

    /** @return array<string,mixed>|null */
    public function buscarCarrito(?string $token, ?int $idUsuario = null): ?array
    {
        $carrito = $this->buscarCarritoActivo($token, false, $idUsuario);

        return $carrito ? $this->armarDatosDelCarrito((int) $carrito->id) : null;
    }

    /** Associate an anonymous cart with the authenticated buyer once. */
    public function vincularCarritoACuenta(string $token, int $idUsuario): ?array
    {
        return DB::transaction(function () use ($token, $idUsuario): ?array {
            // Serialize all claims and order replacements for this buyer.
            DB::table('users')->where('id', $idUsuario)->lockForUpdate()->first();
            $this->vencerCarritosCaducados($idUsuario);
            $carritoSinCuenta = $this->buscarCarritoActivo($token, true);
            if ($carritoSinCuenta === null) {
                return null;
            }

            $carritoDeLaCuenta = $this->buscarCarritoActivo(null, true, $idUsuario);
            if ($carritoDeLaCuenta) {
                $filasCarrito = DB::table('tienda_detalles_carrito')->where('carrito_id', $carritoSinCuenta->id)->orderBy('id')->get();
                foreach ($filasCarrito as $filaCarrito) {
                    $filaMismoConcepto = DB::table('tienda_detalles_carrito')->where('carrito_id', $carritoDeLaCuenta->id)
                        ->where('concepto_catalogo_id', $filaCarrito->concepto_catalogo_id)->where('beneficiario_id', $filaCarrito->beneficiario_id)->first();
                    if ($filaMismoConcepto) {
                        $cantidadSumada = (int) $filaMismoConcepto->cantidad + (int) $filaCarrito->cantidad;
                        // Preserve both selections on overflow; never silently truncate.
                        if ($cantidadSumada > self::MAX_QUANTITY) {
                            throw \Illuminate\Validation\ValidationException::withMessages(['quantity' => 'La selección combinada supera 20 unidades. Ajusta el carrito antes de vincularlo.']);
                        }
                        DB::table('tienda_detalles_carrito')->where('id', $filaMismoConcepto->id)->update(['cantidad' => $cantidadSumada, 'updated_at' => now()]);
                        DB::table('tienda_detalles_carrito')->where('id', $filaCarrito->id)->delete();
                    } else {
                        DB::table('tienda_detalles_carrito')->where('id', $filaCarrito->id)->update(['carrito_id' => $carritoDeLaCuenta->id, 'updated_at' => now()]);
                    }
                }
                DB::table('tienda_carritos')->where('id', $carritoSinCuenta->id)->update(['estado' => 'merged', 'token_hash' => null, 'updated_at' => now()]);
                return $this->armarDatosDelCarrito((int) $carritoDeLaCuenta->id);
            }

            DB::table('tienda_carritos')->where('id', $carritoSinCuenta->id)->update([
                'usuario_id'  => $idUsuario,
                'token_hash' => null,
                'updated_at' => now(),
            ]);

            return $this->armarDatosDelCarrito((int) $carritoSinCuenta->id);
        });
    }

    public function vencerCarritosCaducados(?int $idUsuario = null): int
    {
        $ahora = now();

        return DB::table('tienda_carritos')->where('estado', 'active')
            ->when($idUsuario !== null, fn ($q) => $q->where('usuario_id', $idUsuario))
            ->where('vence_en', '<=', $ahora)
            ->update(['estado' => 'expired', 'token_hash' => null, 'updated_at' => $ahora]);
    }

    /** @return array<string,mixed>|null */
    public function buscarCarritoDelComprador(int $idUsuario): ?array
    {
        $carrito = BuscarCarritoActivo::consultarCarritosActivos()->where('usuario_id', $idUsuario)
            ->latest('id')->first();

        return $carrito ? $this->armarDatosDelCarrito((int) $carrito->id) : null;
    }

    /** @return array<string,mixed>|null */
    public function agregarConcepto(?string $token, int $idConcepto, int $cantidad, ?int $idUsuario = null): ?array
    {
        return DB::transaction(function () use ($token, $idConcepto, $cantidad, $idUsuario): ?array {
            $carrito = $this->buscarCarritoActivo($token, true, $idUsuario);
            if ($carrito === null) {
                return null;
            }

            // Pedidos asks Catalogo; it must not query SISPAGOS tables itself.
            $sePuedePedir = $this->disponibilidadConcepto->sePuedePedir($idConcepto);

            if (! $sePuedePedir) {
                throw new ConceptoNoDisponible();
            }

            $filaCarrito = DB::table('tienda_detalles_carrito')
                ->where('carrito_id', $carrito->id)
                ->where('concepto_catalogo_id', $idConcepto)
                ->whereNull('beneficiario_id')
                ->lockForUpdate()
                ->first();

            if ($filaCarrito) {
                if ((int) $filaCarrito->cantidad + $cantidad > self::MAX_QUANTITY) {
                    throw new LimiteCantidadSuperado();
                }

                DB::table('tienda_detalles_carrito')->where('id', $filaCarrito->id)->update([
                    'cantidad' => (int) $filaCarrito->cantidad + $cantidad,
                    'updated_at' => now(),
                ]);
            } else {
                DB::table('tienda_detalles_carrito')->insert([
                    'carrito_id' => $carrito->id,
                    'concepto_catalogo_id' => $idConcepto,
                    'beneficiario_id' => null,
                    'cantidad' => $cantidad,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            return $this->armarDatosDelCarrito((int) $carrito->id);
        });
    }

    /** @return array<string,mixed>|null */
    public function quitarConcepto(?string $token, int $idFilaCarrito, ?int $idUsuario = null): ?array
    {
        return DB::transaction(function () use ($token, $idFilaCarrito, $idUsuario): ?array {
            $carrito = $this->buscarCarritoActivo($token, true, $idUsuario);
            if ($carrito === null) {
                return null;
            }

            DB::table('tienda_detalles_carrito')
                ->where('carrito_id', $carrito->id)
                ->where('id', $idFilaCarrito)
                ->delete();

            return $this->armarDatosDelCarrito((int) $carrito->id);
        });
    }

    private function buscarCarritoActivo(?string $token, bool $bloquear = false, ?int $idUsuario = null): ?object
    {
        if ($token === null && $idUsuario === null) {
            return null;
        }

        $query = BuscarCarritoActivo::consultarCarritosActivos()
            ->when($token !== null,
                fn ($q) => $q->where('token_hash', hash('sha256', $token))->whereNull('usuario_id'),
                fn ($q) => $q->where('usuario_id', $idUsuario));

        return ($bloquear ? $query->lockForUpdate() : $query)->latest('id')->first();
    }

    /** @return array<string,mixed> */
    private function armarDatosDelCarrito(int $idCarrito): array
    {
        $filasCarrito = DB::table('tienda_detalles_carrito as line')
            ->join('tienda_conceptos_catalogo as catalog', 'catalog.id', '=', 'line.concepto_catalogo_id')
            ->where('line.carrito_id', $idCarrito)
            ->orderBy('line.id')
            ->get([
                'line.id',
                'line.concepto_catalogo_id as catalog_item_id',
                'line.cantidad as quantity',
                'catalog.slug',
            ])
            ->map(static fn (object $filaLeida): array => [
                'id' => (int) $filaLeida->id,
                'catalog_item_id' => (int) $filaLeida->catalog_item_id,
                'slug' => (string) $filaLeida->slug,
                'quantity' => (int) $filaLeida->quantity,
            ])->all();

        if ($filasCarrito !== []) {
            $nombresYPrecios = $this->nombresYPreciosCatalogo->buscarNombresYPrecios(array_column($filasCarrito, 'catalog_item_id'));
            $filasCarrito = array_map(static fn (array $filaCarrito): array => $filaCarrito + (
                $nombresYPrecios->get($filaCarrito['catalog_item_id']) ?? ['name' => null, 'reference_amount' => null]
            ), $filasCarrito);
        }

        return [
            'id' => $idCarrito,
            'status' => 'active',
            'currency' => 'PEN',
            'items' => $filasCarrito,
            'items_count' => array_sum(array_column($filasCarrito, 'quantity')),
            ...$this->nombresYPreciosCatalogo->consultarSiCobroEnLineaEstaActivo(),
            'total_amount' => null,
        ];
    }
}

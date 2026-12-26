<?php

namespace App\Modules\Pedidos\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Pedidos\Services\CrearYModificarPedidos;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Cotiza, crea, modifica y muestra los pedidos del comprador. */
final class CrearYModificarPedidosController extends Controller
{
    public function cotizarCarrito(Request $request, CrearYModificarPedidos $crearYModificarPedidos): JsonResponse
    {
        $datosValidados = $request->validate(['cart_id' => ['required', 'integer', 'min:1']]);
        $cotizacion = $crearYModificarPedidos->cotizarCarrito((int) $request->user()->id, (int) $datosValidados['cart_id']);
        return response()->json(['success' => true, 'data' => [
            'items' => array_map(static fn ($conceptoCotizado) => ['name' => $conceptoCotizado['concept_name'], 'quantity' => $conceptoCotizado['quantity'], 'total_amount' => CrearYModificarPedidos::convertirCentimosATexto($conceptoCotizado['total_cents'])], $cotizacion['items']),
            'total_amount' => CrearYModificarPedidos::convertirCentimosATexto($cotizacion['total_cents']), 'currency' => 'PEN',
        ]])->header('Cache-Control', 'no-store');
    }

    public function crearPedido(Request $request, CrearYModificarPedidos $crearYModificarPedidos): JsonResponse
    {
        $datosValidados = $request->validate(['cart_id' => ['required', 'integer', 'min:1']]);
        return response()->json(['success' => true, 'data' => $crearYModificarPedidos->crearPedido((int) $request->user()->id, (int) $datosValidados['cart_id'])], 201)->header('Cache-Control', 'no-store');
    }

    public function modificarPedido(Request $request, string $codigoPedido, CrearYModificarPedidos $crearYModificarPedidos): JsonResponse
    {
        $datosValidados = $request->validate(['cart_token' => ['nullable', 'string', 'regex:/^[a-f0-9]{64}$/D']]);
        return response()->json(['success' => true, 'data' => $crearYModificarPedidos->modificarPedido((int) $request->user()->id, $codigoPedido, $datosValidados['cart_token'] ?? null)])
            ->header('Cache-Control', 'no-store');
    }

    public function listarPedidos(Request $request, CrearYModificarPedidos $crearYModificarPedidos): JsonResponse
    {
        $datosValidados = $request->validate(['page' => ['sometimes', 'integer', 'min:1', 'max:100000']]);
        return response()->json(['success' => true, 'data' => $crearYModificarPedidos->listarPedidos((int) $request->user()->id, (int) ($datosValidados['page'] ?? 1))])->header('Cache-Control', 'no-store');
    }

    public function verPedido(Request $request, string $codigoPedido, CrearYModificarPedidos $crearYModificarPedidos): JsonResponse
    {
        return response()->json(['success' => true, 'data' => $crearYModificarPedidos->verPedido((int) $request->user()->id, $codigoPedido)])->header('Cache-Control', 'no-store');
    }
}

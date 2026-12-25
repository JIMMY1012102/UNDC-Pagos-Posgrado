<?php

namespace App\Modules\Pedidos\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Pedidos\Services\CrearYModificarPedidos;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Cotiza, crea, modifica y muestra los pedidos del comprador. */
final class CrearYModificarPedidosController extends Controller
{
    public function cotizarCarrito(Request $request, CrearYModificarPedidos $orders): JsonResponse
    {
        $data = $request->validate(['cart_id' => ['required', 'integer', 'min:1']]);
        $quote = $orders->cotizarCarrito((int) $request->user()->id, (int) $data['cart_id']);
        return response()->json(['success' => true, 'data' => [
            'items' => array_map(static fn ($line) => ['name' => $line['concept_name'], 'quantity' => $line['quantity'], 'total_amount' => CrearYModificarPedidos::convertirCentimosATexto($line['total_cents'])], $quote['items']),
            'total_amount' => CrearYModificarPedidos::convertirCentimosATexto($quote['total_cents']), 'currency' => 'PEN',
        ]])->header('Cache-Control', 'no-store');
    }

    public function crearPedido(Request $request, CrearYModificarPedidos $orders): JsonResponse
    {
        $data = $request->validate(['cart_id' => ['required', 'integer', 'min:1']]);
        return response()->json(['success' => true, 'data' => $orders->crearPedido((int) $request->user()->id, (int) $data['cart_id'])], 201)->header('Cache-Control', 'no-store');
    }

    public function modificarPedido(Request $request, string $code, CrearYModificarPedidos $orders): JsonResponse
    {
        $data = $request->validate(['cart_token' => ['nullable', 'string', 'regex:/^[a-f0-9]{64}$/D']]);
        return response()->json(['success' => true, 'data' => $orders->modificarPedido((int) $request->user()->id, $code, $data['cart_token'] ?? null)])
            ->header('Cache-Control', 'no-store');
    }

    public function listarPedidos(Request $request, CrearYModificarPedidos $orders): JsonResponse
    {
        $data = $request->validate(['page' => ['sometimes', 'integer', 'min:1', 'max:100000']]);
        return response()->json(['success' => true, 'data' => $orders->listarPedidos((int) $request->user()->id, (int) ($data['page'] ?? 1))])->header('Cache-Control', 'no-store');
    }

    public function verPedido(Request $request, string $code, CrearYModificarPedidos $orders): JsonResponse
    {
        return response()->json(['success' => true, 'data' => $orders->verPedido((int) $request->user()->id, $code)])->header('Cache-Control', 'no-store');
    }
}

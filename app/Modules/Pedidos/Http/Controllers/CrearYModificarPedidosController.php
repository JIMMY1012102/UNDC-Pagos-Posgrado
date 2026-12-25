<?php

namespace App\Modules\Pedidos\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Pedidos\Services\CrearYModificarPedidos;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Cotiza, crea, modifica y muestra los pedidos del comprador. */
final class CrearYModificarPedidosController extends Controller
{
    public function quote(Request $request, CrearYModificarPedidos $orders): JsonResponse
    {
        $data = $request->validate(['cart_id' => ['required', 'integer', 'min:1']]);
        $quote = $orders->quote((int) $request->user()->id, (int) $data['cart_id']);
        return response()->json(['success' => true, 'data' => [
            'items' => array_map(static fn ($line) => ['name' => $line['concept_name'], 'quantity' => $line['quantity'], 'total_amount' => CrearYModificarPedidos::money($line['total_cents'])], $quote['items']),
            'total_amount' => CrearYModificarPedidos::money($quote['total_cents']), 'currency' => 'PEN',
        ]])->header('Cache-Control', 'no-store');
    }

    public function store(Request $request, CrearYModificarPedidos $orders): JsonResponse
    {
        $data = $request->validate(['cart_id' => ['required', 'integer', 'min:1']]);
        return response()->json(['success' => true, 'data' => $orders->create((int) $request->user()->id, (int) $data['cart_id'])], 201)->header('Cache-Control', 'no-store');
    }

    public function modify(Request $request, string $code, CrearYModificarPedidos $orders): JsonResponse
    {
        $data = $request->validate(['cart_token' => ['nullable', 'string', 'regex:/^[a-f0-9]{64}$/D']]);
        return response()->json(['success' => true, 'data' => $orders->modify((int) $request->user()->id, $code, $data['cart_token'] ?? null)])
            ->header('Cache-Control', 'no-store');
    }

    public function index(Request $request, CrearYModificarPedidos $orders): JsonResponse
    {
        $data = $request->validate(['page' => ['sometimes', 'integer', 'min:1', 'max:100000']]);
        return response()->json(['success' => true, 'data' => $orders->listing((int) $request->user()->id, (int) ($data['page'] ?? 1))])->header('Cache-Control', 'no-store');
    }

    public function show(Request $request, string $code, CrearYModificarPedidos $orders): JsonResponse
    {
        return response()->json(['success' => true, 'data' => $orders->show((int) $request->user()->id, $code)])->header('Cache-Control', 'no-store');
    }
}

<?php

namespace App\Modules\Pedidos\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalogo\Contracts\NombresYPreciosCatalogo;
use App\Modules\Usuarios\Services\GuardarPerfilComprador;
use App\Modules\Pedidos\Services\AgregarYQuitarDelCarrito;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/** Une el carrito a la cuenta y muestra el resumen antes de pagar. */
final class ResumenAntesDePagarController extends Controller
{
    public function vincularCarritoACuenta(Request $request, AgregarYQuitarDelCarrito $carts): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'cart_token' => ['required', 'string', 'regex:/^[a-f0-9]{64}$/D'],
        ]);
        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => 'Token de carrito inválido.'], 422)->header('Cache-Control', 'no-store');
        }

        $cart = $carts->vincularCarritoACuenta($validator->validated()['cart_token'], (int) $request->user()->id);

        return $cart === null
            ? response()->json(['success' => false, 'message' => 'Carrito vencido o ya vinculado.'], 404)->header('Cache-Control', 'no-store')
            : response()->json(['success' => true, 'data' => $cart, 'message' => 'Carrito vinculado a la cuenta.'])->header('Cache-Control', 'no-store');
    }

    public function mostrarResumenAntesDePagar(Request $request, AgregarYQuitarDelCarrito $carts, GuardarPerfilComprador $profiles, NombresYPreciosCatalogo $catalog): JsonResponse
    {
        $userId = (int) $request->user()->id;
        $complete = $profiles->tienePerfilCompleto($userId);
        $cart = $carts->buscarCarritoDelComprador($userId);

        return response()->json([
            'success' => true,
            'data' => [
                'profile_complete' => $complete,
                'profile' => $profiles->buscarPerfil($userId),
                'cart' => $cart,
                'next_step' => ! $complete ? 'complete_profile' : ($cart === null || $cart['items_count'] === 0 ? 'cart' : 'review'),
                ...$catalog->consultarSiCobroEnLineaEstaActivo(),
                'total_amount' => null,
            ],
            'message' => 'Importes oficiales; la disponibilidad de cobro se configura por separado.',
        ])->header('Cache-Control', 'no-store');
    }
}

<?php

namespace App\Modules\Pedidos\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Pedidos\Exceptions\ConceptoNoDisponible;
use App\Modules\Pedidos\Exceptions\LimiteCantidadSuperado;
use App\Modules\Pedidos\Services\AgregarYQuitarDelCarrito;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/** Crea y muestra el carrito, y agrega o quita conceptos. */
final class AgregarYQuitarDelCarritoController extends Controller
{
    public function crearCarrito(AgregarYQuitarDelCarrito $agregarYQuitarDelCarrito): JsonResponse
    {
        $carritoCreado = $agregarYQuitarDelCarrito->crearCarrito();

        return response()->json([
            'success' => true,
            'data' => $carritoCreado,
            'message' => 'Carrito de precompra creado.',
        ], 201)->header('Cache-Control', 'no-store');
    }

    public function verCarrito(Request $request, AgregarYQuitarDelCarrito $agregarYQuitarDelCarrito): JsonResponse
    {
        $token = $this->leerTokenDelCarrito($request);
        if ($this->faltaTokenDelCarrito($request, $token)) {
            return $this->responderTokenInvalido();
        }

        $carrito = $agregarYQuitarDelCarrito->buscarCarrito($token, $request->user()?->id);

        return $carrito === null ? $this->responderCarritoNoDisponible() : response()->json([
            'success' => true,
            'data' => $carrito,
            'message' => 'Carrito consultado.',
        ])->header('Cache-Control', 'no-store');
    }

    public function agregarConcepto(Request $request, AgregarYQuitarDelCarrito $agregarYQuitarDelCarrito): JsonResponse
    {
        $token = $this->leerTokenDelCarrito($request);
        if ($this->faltaTokenDelCarrito($request, $token)) {
            return $this->responderTokenInvalido();
        }

        $validator = Validator::make($request->all(), [
            'catalog_item_id' => ['required', 'integer', 'min:1'],
            'quantity' => ['required', 'integer', 'between:1,20'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'data' => null,
                'message' => 'Datos de carrito no válidos.',
                'errors' => $validator->errors(),
            ], 422)->header('Cache-Control', 'no-store');
        }

        try {
            $carrito = $agregarYQuitarDelCarrito->agregarConcepto($token, (int) $validator->validated()['catalog_item_id'], (int) $validator->validated()['quantity'], $request->user()?->id);
        } catch (ConceptoNoDisponible|LimiteCantidadSuperado $e) {
            $superoLaCantidad = $e instanceof LimiteCantidadSuperado;

            return response()->json([
                'success' => false,
                'data' => null,
                'message' => $superoLaCantidad
                    ? 'Se excedió la cantidad permitida por concepto.'
                    : 'Concepto no disponible para este catálogo.',
            ], $superoLaCantidad ? 422 : 409)->header('Cache-Control', 'no-store');
        }

        return $carrito === null ? $this->responderCarritoNoDisponible() : response()->json([
            'success' => true,
            'data' => $carrito,
            'message' => 'Concepto agregado al carrito.',
        ])->header('Cache-Control', 'no-store');
    }

    public function quitarConcepto(Request $request, int $idFilaCarrito, AgregarYQuitarDelCarrito $agregarYQuitarDelCarrito): JsonResponse
    {
        $token = $this->leerTokenDelCarrito($request);
        if ($this->faltaTokenDelCarrito($request, $token)) {
            return $this->responderTokenInvalido();
        }

        $carrito = $agregarYQuitarDelCarrito->quitarConcepto($token, $idFilaCarrito, $request->user()?->id);

        return $carrito === null ? $this->responderCarritoNoDisponible() : response()->json([
            'success' => true,
            'data' => $carrito,
            'message' => 'Carrito actualizado.',
        ])->header('Cache-Control', 'no-store');
    }

    private function faltaTokenDelCarrito(Request $request, ?string $token): bool
    {
        return $token === null && ($request->bearerToken() !== null || $request->user() === null);
    }

    private function leerTokenDelCarrito(Request $request): ?string
    {
        $token = $request->bearerToken();

        return is_string($token) && preg_match('/^[a-f0-9]{64}$/D', $token) ? $token : null;
    }

    private function responderTokenInvalido(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'data' => null,
            'message' => 'Se requiere un token válido de carrito.',
        ], 401)->header('Cache-Control', 'no-store');
    }

    private function responderCarritoNoDisponible(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'data' => null,
            'message' => 'Carrito no disponible.',
        ], 404)->header('Cache-Control', 'no-store');
    }
}

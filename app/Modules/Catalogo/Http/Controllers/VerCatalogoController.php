<?php

namespace App\Modules\Catalogo\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalogo\Services\ListarCatalogoPorOficina;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Entrega en JSON las oficinas y los conceptos publicados. */
final class VerCatalogoController extends Controller
{
    // Esta clase es la puerta entre las rutas HTTP y el servicio del catálogo:
    // recibe lo que pidió el navegador y devuelve una respuesta JSON.

    // Historia: el navegador solicita GET /api/v1/tienda/catalogo/oficinas.
    // La ruta aplica su límite de solicitudes y Laravel llama a esta acción.
    public function listarOficinas(ListarCatalogoPorOficina $listarCatalogoPorOficina): JsonResponse
    {
        // Laravel entrega ListarCatalogoPorOficina automáticamente; el servicio busca las oficinas
        // disponibles y este controlador no consulta directamente las tablas.
        // La colección se convierte en un arreglo para incluirla en la respuesta JSON.
        // no-store pide al navegador y a los intermediarios que no guarden la respuesta HTTP.
        return response()->json([
            'success' => true,
            'data' => $listarCatalogoPorOficina->listarOficinas()->values()->all(),
            'message' => 'Oficinas con catálogo disponible.',
        ])->header('Cache-Control', 'no-store');
    }

    // Historia: el navegador solicita GET /api/v1/tienda/catalogo?office_id=7.
    // La ruta limita las solicitudes y, al ser un controlador de una sola acción,
    // Laravel dirige la petición a este método.
    public function __invoke(Request $request, ListarCatalogoPorOficina $listarCatalogoPorOficina): JsonResponse
    {
        // Primero, el controlador lee office_id de la URL. Se exige una oficina explícita:
        // no se inventa una oficina predeterminada ni se supone una correspondencia por slug.
        $idOficina = $request->query('office_id');

        // Antes de consultar, se comprueba que office_id sea un entero positivo válido.
        // Esto rechaza valores vacíos, arreglos, signos, decimales y números fuera del rango de PHP.
        if (! is_string($idOficina) || ! preg_match('/^[1-9][0-9]*$/', $idOficina) || filter_var($idOficina, FILTER_VALIDATE_INT) === false) {
            // Si el dato no sirve, el sistema termina aquí y explica el problema con HTTP 422;
            // así no envía una consulta inválida al servicio.
            return response()->json([
                'success' => false,
                'data' => null,
                'message' => 'Debe indicar un identificador de oficina válido.',
                'errors' => ['office_id' => ['El campo office_id debe ser un entero positivo.']],
            ], 422);
        }

        // Si el dato es válido, se convierte a entero y se entrega al servicio.
        // El servicio busca los productos publicados y sus precios de referencia.
        // Finalmente, el controlador empaqueta el resultado en JSON para devolverlo al navegador.
        return response()->json([
            'success' => true,
            'data' => $listarCatalogoPorOficina->listarConceptosDeOficina((int) $idOficina)->values()->all(),
            'message' => 'Catálogo consultado correctamente.',
        ]);
    }
}


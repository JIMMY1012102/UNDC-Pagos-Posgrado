<?php

namespace App\Modules\Usuarios\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Usuarios\Services\GuardarPerfilComprador;
use App\Modules\Usuarios\Validation\ReglasPerfilComprador;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/** Entrega y guarda en JSON el perfil del comprador. */
final class PerfilCompradorApiController extends Controller
{
    public function verPerfil(Request $request, GuardarPerfilComprador $guardarPerfilComprador): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $guardarPerfilComprador->buscarPerfil((int) $request->user()->id),
            'message' => 'Perfil del comprador consultado.',
        ])->header('Cache-Control', 'no-store');
    }

    public function consultarSiPerfilEstaCompleto(Request $request, GuardarPerfilComprador $guardarPerfilComprador): JsonResponse
    {
        $perfilCompleto = $guardarPerfilComprador->tienePerfilCompleto((int) $request->user()->id);

        return response()->json([
            'success' => true,
            'data' => [
                'authenticated' => true,
                'profile_complete' => $perfilCompleto,
                'next_step' => $perfilCompleto ? 'tienda' : 'complete_profile',
                'profile' => $guardarPerfilComprador->buscarPerfil((int) $request->user()->id),
            ],
            'message' => $perfilCompleto ? 'El comprador ya completó su registro.' : 'Debe completar sus datos personales.',
        ])->header('Cache-Control', 'no-store');
    }

    public function guardarPerfil(Request $request, GuardarPerfilComprador $guardarPerfilComprador): JsonResponse
    {
        $datosPerfil = ReglasPerfilComprador::limpiarDatosDelPerfil($request->all());
        $validator = Validator::make($datosPerfil, ReglasPerfilComprador::reglasConCamposExtra($datosPerfil, [
            'contact_email' => ['nullable', 'email', 'max:254'],
        ]), ReglasPerfilComprador::mensajesDeError());
        if ($validator->fails()) {
            return response()->json([
                'success' => false, 'data' => null,
                'message' => 'Datos personales no válidos.',
                'errors' => $validator->errors(),
            ], 422)->header('Cache-Control', 'no-store');
        }

        return response()->json([
            'success' => true,
            'data' => $guardarPerfilComprador->guardarPerfil((int) $request->user()->id, $validator->validated()),
            'message' => 'Perfil del comprador guardado.',
        ])->header('Cache-Control', 'no-store');
    }
}

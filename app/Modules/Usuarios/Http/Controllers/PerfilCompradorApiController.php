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
    public function show(Request $request, GuardarPerfilComprador $service): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $service->find((int) $request->user()->id),
            'message' => 'Perfil del comprador consultado.',
        ])->header('Cache-Control', 'no-store');
    }

    public function state(Request $request, GuardarPerfilComprador $service): JsonResponse
    {
        $complete = $service->isComplete((int) $request->user()->id);

        return response()->json([
            'success' => true,
            'data' => [
                'authenticated' => true,
                'profile_complete' => $complete,
                'next_step' => $complete ? 'tienda' : 'complete_profile',
                'profile' => $service->find((int) $request->user()->id),
            ],
            'message' => $complete ? 'El comprador ya completó su registro.' : 'Debe completar sus datos personales.',
        ])->header('Cache-Control', 'no-store');
    }

    public function update(Request $request, GuardarPerfilComprador $service): JsonResponse
    {
        $input = ReglasPerfilComprador::normalize($request->all());
        $validator = Validator::make($input, ReglasPerfilComprador::rulesWith($input, [
            'contact_email' => ['nullable', 'email', 'max:254'],
        ]), ReglasPerfilComprador::messages());
        if ($validator->fails()) {
            return response()->json([
                'success' => false, 'data' => null,
                'message' => 'Datos personales no válidos.',
                'errors' => $validator->errors(),
            ], 422)->header('Cache-Control', 'no-store');
        }

        return response()->json([
            'success' => true,
            'data' => $service->save((int) $request->user()->id, $validator->validated()),
            'message' => 'Perfil del comprador guardado.',
        ])->header('Cache-Control', 'no-store');
    }
}

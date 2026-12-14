<?php

namespace App\Modules\Asistente\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Asistente\Exceptions\AssistantUnavailable;
use App\Modules\Asistente\Services\AssistantFaq;
use App\Modules\Asistente\Services\AssistantMenu;
use App\Modules\Asistente\Services\AssistantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class AssistantController extends Controller
{
    public function __invoke(Request $request, AssistantService $assistant, AssistantMenu $menu): JsonResponse
    {
        $data = $request->validate([
            'message' => ['required_without:faq_id', 'nullable', 'string', 'max:4000'],
            'faq_id' => ['nullable', 'string', 'max:160'],
        ]);

        // Pregunta del menú guiado: se responde con la guía, sin llamar a la IA.
        if (filled($data['faq_id'] ?? null)) {
            $node = $menu->node($data['faq_id']);

            if ($node === null || $node['respuesta'] === null) {
                return response()->json([
                    'success' => false,
                    'data' => null,
                    'message' => 'La pregunta del menú no existe.',
                    'errors' => ['faq_id' => ['La pregunta del menú no existe.']],
                ], 422)->header('Cache-Control', 'no-store');
            }

            return response()->json([
                'success' => true,
                'data' => ['answer' => $node['respuesta'], 'nodo' => $node],
                'message' => 'Respuesta de la guía.',
            ])->header('Cache-Control', 'no-store');
        }

        try {
            $answer = $assistant->reply($data['message']);
        } catch (AssistantUnavailable) {
            // Proveedor caído, sin cupo (429) o sin tiempo: se ofrece la raíz del menú.
            return response()->json([
                'success' => true,
                'data' => ['answer' => AssistantFaq::FALLBACK, 'menu' => $menu->root()],
                'message' => 'Respuesta de respaldo.',
            ])->header('Cache-Control', 'no-store');
        }

        return response()->json([
            'success' => true,
            'data' => ['answer' => $answer],
            'message' => 'Respuesta generada.',
        ])->header('Cache-Control', 'no-store');
    }

    /** Menú guiado: sin `nodo` devuelve la raíz; con `nodo`, ese nodo. No usa IA. */
    public function faq(Request $request, AssistantMenu $menu): JsonResponse
    {
        $data = $request->validate(['nodo' => ['nullable', 'string', 'max:160']]);
        $node = $menu->node($data['nodo'] ?? null);

        if ($node === null) {
            return response()->json([
                'success' => false,
                'data' => null,
                'message' => 'El nodo del menú no existe.',
                'errors' => ['nodo' => ['El nodo del menú no existe.']],
            ], 404)->header('Cache-Control', 'no-store');
        }

        return response()->json([
            'success' => true,
            'data' => $node,
            'message' => 'Menú de preguntas.',
        ])->header('Cache-Control', 'no-store');
    }
}

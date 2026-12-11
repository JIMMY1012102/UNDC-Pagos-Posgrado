<?php

namespace App\Modules\Asistente\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Asistente\Exceptions\AssistantUnavailable;
use App\Modules\Asistente\Services\AssistantFaq;
use App\Modules\Asistente\Services\AssistantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class AssistantController extends Controller
{
    public function __invoke(Request $request, AssistantService $assistant, AssistantFaq $faq): JsonResponse
    {
        $data = $request->validate([
            'message' => ['required_without:faq_id', 'nullable', 'string', 'max:4000'],
            'faq_id' => ['nullable', 'string', 'max:160'],
        ]);

        // Pregunta frecuente: se responde con la guía, sin llamar a la IA.
        if (filled($data['faq_id'] ?? null)) {
            $answer = $faq->answer($data['faq_id']);

            if ($answer === null) {
                return response()->json([
                    'success' => false,
                    'data' => null,
                    'message' => 'La pregunta frecuente no existe.',
                    'errors' => ['faq_id' => ['La pregunta frecuente no existe.']],
                ], 422)->header('Cache-Control', 'no-store');
            }

            return response()->json([
                'success' => true,
                'data' => ['answer' => $answer],
                'message' => 'Respuesta de la guía.',
            ])->header('Cache-Control', 'no-store');
        }

        try {
            $answer = $assistant->reply($data['message']);
        } catch (AssistantUnavailable) {
            // Proveedor caído, sin cupo (429) o sin tiempo: se ofrecen las preguntas frecuentes.
            return response()->json([
                'success' => true,
                'data' => ['answer' => AssistantFaq::FALLBACK, 'faq' => $faq->list()],
                'message' => 'Respuesta de respaldo.',
            ])->header('Cache-Control', 'no-store');
        }

        return response()->json([
            'success' => true,
            'data' => ['answer' => $answer],
            'message' => 'Respuesta generada.',
        ])->header('Cache-Control', 'no-store');
    }

    public function faq(AssistantFaq $faq): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $faq->list(),
            'message' => 'Preguntas frecuentes.',
        ])->header('Cache-Control', 'no-store');
    }
}

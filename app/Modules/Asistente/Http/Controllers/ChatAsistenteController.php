<?php

namespace App\Modules\Asistente\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Asistente\Exceptions\AsistenteNoDisponible;
use App\Modules\Asistente\Services\PreguntasFrecuentesAsistente;
use App\Modules\Asistente\Services\MenuPreguntasAsistente;
use App\Modules\Asistente\Services\ResponderMensajeAsistente;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Recibe los mensajes del chat de OTIA y muestra su menú de preguntas. */
final class ChatAsistenteController extends Controller
{
    public function __invoke(Request $request, ResponderMensajeAsistente $responderMensajeAsistente, MenuPreguntasAsistente $menuPreguntasAsistente): JsonResponse
    {
        $datosValidados = $request->validate([
            'message' => ['required_without:faq_id', 'nullable', 'string', 'max:4000'],
            'faq_id' => ['nullable', 'string', 'max:160'],
        ]);

        // Pregunta del menú guiado: se responde con la guía, sin llamar a la IA.
        if (filled($datosValidados['faq_id'] ?? null)) {
            $nodo = $menuPreguntasAsistente->buscarOpcionDelMenu($datosValidados['faq_id']);

            if ($nodo === null || $nodo['respuesta'] === null) {
                return response()->json([
                    'success' => false,
                    'data' => null,
                    'message' => 'La pregunta del menú no existe.',
                    'errors' => ['faq_id' => ['La pregunta del menú no existe.']],
                ], 422)->header('Cache-Control', 'no-store');
            }

            return response()->json([
                'success' => true,
                'data' => ['answer' => $nodo['respuesta'], 'nodo' => $nodo],
                'message' => 'Respuesta de la guía.',
            ])->header('Cache-Control', 'no-store');
        }

        try {
            $respuestaIA = $responderMensajeAsistente->responderMensaje($datosValidados['message']);
        } catch (AsistenteNoDisponible) {
            // Proveedor caído, sin cupo (429) o sin tiempo: se ofrece la raíz del menú.
            return response()->json([
                'success' => true,
                'data' => ['answer' => PreguntasFrecuentesAsistente::FALLBACK, 'menu' => $menuPreguntasAsistente->listarTemasPrincipales()],
                'message' => 'Respuesta de respaldo.',
            ])->header('Cache-Control', 'no-store');
        }

        return response()->json([
            'success' => true,
            'data' => ['answer' => $respuestaIA],
            'message' => 'Respuesta generada.',
        ])->header('Cache-Control', 'no-store');
    }

    /** Menú guiado: sin `nodo` devuelve la raíz; con `nodo`, ese nodo. No usa IA. */
    public function mostrarMenuPreguntas(Request $request, MenuPreguntasAsistente $menuPreguntasAsistente): JsonResponse
    {
        $datosValidados = $request->validate(['nodo' => ['nullable', 'string', 'max:160']]);
        $nodo = $menuPreguntasAsistente->buscarOpcionDelMenu($datosValidados['nodo'] ?? null);

        if ($nodo === null) {
            return response()->json([
                'success' => false,
                'data' => null,
                'message' => 'El nodo del menú no existe.',
                'errors' => ['nodo' => ['El nodo del menú no existe.']],
            ], 404)->header('Cache-Control', 'no-store');
        }

        return response()->json([
            'success' => true,
            'data' => $nodo,
            'message' => 'Menú de preguntas.',
        ])->header('Cache-Control', 'no-store');
    }
}

<?php

namespace App\Modules\Asistente\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Preguntas frecuentes de OTIA tomadas de docs/GUIA_USUARIO_OTIA.md (solo lectura):
 * cada título «## ¿…?» es una pregunta y el texto que sigue es su respuesta.
 */
class PreguntasFrecuentesAsistente
{
    public const FALLBACK = 'Ahora mismo no puedo responder esa pregunta, pero aquí tienes las preguntas frecuentes.';

    public function __construct(private readonly ?string $rutaGuia = null)
    {
    }

    /** @return list<array{id: string, pregunta: string}> */
    public function listarPreguntas(): array
    {
        return array_map(
            static fn (array $preguntaFrecuente): array => ['id' => $preguntaFrecuente['id'], 'pregunta' => $preguntaFrecuente['pregunta']],
            array_values($this->cargarPreguntas()),
        );
    }

    /** Respuesta en texto plano, o null si el id no existe. */
    public function buscarRespuesta(string $idPregunta): ?string
    {
        return $this->cargarPreguntas()[$idPregunta]['respuesta'] ?? null;
    }

    /** @return array<string, array{id: string, pregunta: string, respuesta: string}> */
    private function cargarPreguntas(): array
    {
        $rutaGuia = $this->rutaGuia ?? base_path('docs/GUIA_USUARIO_OTIA.md');

        if (! is_file($rutaGuia) || ! is_readable($rutaGuia)) {
            return [];
        }

        $claveCache = 'asistente.faq.'.md5($rutaGuia).'.'.(int) filemtime($rutaGuia);

        return Cache::remember($claveCache, 3600, fn (): array => $this->extraerPreguntasDeGuia((string) file_get_contents($rutaGuia)));
    }

    /** @return array<string, array{id: string, pregunta: string, respuesta: string}> */
    private function extraerPreguntasDeGuia(string $textoGuia): array
    {
        $preguntas = [];
        $partesGuia = preg_split('/^##\s+(.+)$/m', $textoGuia, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [];

        for ($i = 1; $i + 1 < count($partesGuia); $i += 2) {
            $pregunta = trim($partesGuia[$i]);

            if (! str_starts_with($pregunta, '¿') || ! str_ends_with($pregunta, '?')) {
                continue;
            }

            $idPregunta = Str::slug($pregunta);
            $respuesta = $this->quitarMarkdown($partesGuia[$i + 1]);

            if ($idPregunta === '' || $respuesta === '' || isset($preguntas[$idPregunta])) {
                continue;
            }

            $preguntas[$idPregunta] = ['id' => $idPregunta, 'pregunta' => $pregunta, 'respuesta' => $respuesta];
        }

        return $preguntas;
    }

    /** Quita el marcado Markdown para mostrarlo como texto en el chat. */
    private function quitarMarkdown(string $texto): string
    {
        $texto = preg_replace('/^#{1,6}\s+.*$/m', '', $texto) ?? $texto;
        $texto = preg_replace('/^\s*[-*]\s+/m', '• ', $texto) ?? $texto;
        $texto = preg_replace('/(\*\*|__|`)/', '', $texto) ?? $texto;
        $texto = preg_replace('/\n{3,}/', "\n\n", $texto) ?? $texto;

        return trim($texto);
    }
}

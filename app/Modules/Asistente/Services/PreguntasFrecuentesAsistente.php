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

    public function __construct(private readonly ?string $path = null)
    {
    }

    /** @return list<array{id: string, pregunta: string}> */
    public function listarPreguntas(): array
    {
        return array_map(
            static fn (array $item): array => ['id' => $item['id'], 'pregunta' => $item['pregunta']],
            array_values($this->cargarPreguntas()),
        );
    }

    /** Respuesta en texto plano, o null si el id no existe. */
    public function buscarRespuesta(string $id): ?string
    {
        return $this->cargarPreguntas()[$id]['respuesta'] ?? null;
    }

    /** @return array<string, array{id: string, pregunta: string, respuesta: string}> */
    private function cargarPreguntas(): array
    {
        $path = $this->path ?? base_path('docs/GUIA_USUARIO_OTIA.md');

        if (! is_file($path) || ! is_readable($path)) {
            return [];
        }

        $key = 'asistente.faq.'.md5($path).'.'.(int) filemtime($path);

        return Cache::remember($key, 3600, fn (): array => $this->extraerPreguntasDeGuia((string) file_get_contents($path)));
    }

    /** @return array<string, array{id: string, pregunta: string, respuesta: string}> */
    private function extraerPreguntasDeGuia(string $markdown): array
    {
        $items = [];
        $parts = preg_split('/^##\s+(.+)$/m', $markdown, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [];

        for ($i = 1; $i + 1 < count($parts); $i += 2) {
            $question = trim($parts[$i]);

            if (! str_starts_with($question, '¿') || ! str_ends_with($question, '?')) {
                continue;
            }

            $id = Str::slug($question);
            $answer = $this->quitarMarkdown($parts[$i + 1]);

            if ($id === '' || $answer === '' || isset($items[$id])) {
                continue;
            }

            $items[$id] = ['id' => $id, 'pregunta' => $question, 'respuesta' => $answer];
        }

        return $items;
    }

    /** Quita el marcado Markdown para mostrarlo como texto en el chat. */
    private function quitarMarkdown(string $text): string
    {
        $text = preg_replace('/^#{1,6}\s+.*$/m', '', $text) ?? $text;
        $text = preg_replace('/^\s*[-*]\s+/m', '• ', $text) ?? $text;
        $text = preg_replace('/(\*\*|__|`)/', '', $text) ?? $text;
        $text = preg_replace('/\n{3,}/', "\n\n", $text) ?? $text;

        return trim($text);
    }
}

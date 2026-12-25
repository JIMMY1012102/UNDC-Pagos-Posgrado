<?php

namespace App\Modules\Asistente\Services;

/** Carga la guía de uso de la página (docs/GUIA_USUARIO_OTIA.md) como segunda fuente de OTIA. */
class LeerGuiaDeUsoParaIA
{
    private const MAX_CHARS = 12000;

    public function __construct(private readonly ?string $path = null)
    {
    }

    /** Texto de la guía, o cadena vacía si el archivo no existe o está vacío. */
    public function leerGuia(): string
    {
        $path = $this->path ?? base_path('docs/GUIA_USUARIO_OTIA.md');

        if (! is_file($path) || ! is_readable($path)) {
            return '';
        }

        $text = trim((string) file_get_contents($path));

        return mb_strlen($text) > self::MAX_CHARS ? mb_substr($text, 0, self::MAX_CHARS) : $text;
    }
}

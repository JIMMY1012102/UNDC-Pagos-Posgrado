<?php

namespace App\Modules\Asistente\Services;

/** Carga la guía de uso de la página (docs/GUIA_USUARIO_OTIA.md) como segunda fuente de OTIA. */
class LeerGuiaDeUsoParaIA
{
    private const MAX_CHARS = 12000;

    public function __construct(private readonly ?string $rutaGuia = null)
    {
    }

    /** Texto de la guía, o cadena vacía si el archivo no existe o está vacío. */
    public function leerGuia(): string
    {
        $rutaGuia = $this->rutaGuia ?? base_path('docs/GUIA_USUARIO_OTIA.md');

        if (! is_file($rutaGuia) || ! is_readable($rutaGuia)) {
            return '';
        }

        $textoGuia = trim((string) file_get_contents($rutaGuia));

        return mb_strlen($textoGuia) > self::MAX_CHARS ? mb_substr($textoGuia, 0, self::MAX_CHARS) : $textoGuia;
    }
}

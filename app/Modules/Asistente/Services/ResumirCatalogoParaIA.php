<?php

namespace App\Modules\Asistente\Services;

use App\Modules\Catalogo\Services\ListarCatalogoPorOficina;
use Throwable;

/** Resume el catálogo publicado en texto compacto para dárselo al modelo. */
class ResumirCatalogoParaIA
{
    private const MAX_CHARS = 8000;

    public function __construct(private readonly ListarCatalogoPorOficina $catalog)
    {
    }

    public function resumirCatalogo(): string
    {
        try {
            $lines = [];
            foreach ($this->catalog->listarOficinas() as $office) {
                foreach ($this->catalog->listarConceptosDeOficina((int) $office['id']) as $item) {
                    $lines[] = sprintf(
                        '%s · %s · S/ %s · %s · %s',
                        $item['code'],
                        $item['name'],
                        $item['reference_amount'],
                        $item['category_name'] ?? $item['category'] ?? '-',
                        $office['name'],
                    );
                }
            }
        } catch (Throwable) {
            return '';
        }

        $text = implode("\n", $lines);

        return mb_strlen($text) > self::MAX_CHARS ? mb_substr($text, 0, self::MAX_CHARS) : $text;
    }
}

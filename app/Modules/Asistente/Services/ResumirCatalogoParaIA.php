<?php

namespace App\Modules\Asistente\Services;

use App\Modules\Catalogo\Services\ListarCatalogoPorOficina;
use Throwable;

/** Resume el catálogo publicado en texto compacto para dárselo al modelo. */
class ResumirCatalogoParaIA
{
    private const MAX_CHARS = 8000;

    public function __construct(private readonly ListarCatalogoPorOficina $listarCatalogoPorOficina)
    {
    }

    public function resumirCatalogo(): string
    {
        try {
            $renglones = [];
            foreach ($this->listarCatalogoPorOficina->listarOficinas() as $oficina) {
                foreach ($this->listarCatalogoPorOficina->listarConceptosDeOficina((int) $oficina['id']) as $concepto) {
                    $renglones[] = sprintf(
                        '%s · %s · S/ %s · %s · %s',
                        $concepto['code'],
                        $concepto['name'],
                        $concepto['reference_amount'],
                        $concepto['category_name'] ?? $concepto['category'] ?? '-',
                        $oficina['name'],
                    );
                }
            }
        } catch (Throwable) {
            return '';
        }

        $resumen = implode("\n", $renglones);

        return mb_strlen($resumen) > self::MAX_CHARS ? mb_substr($resumen, 0, self::MAX_CHARS) : $resumen;
    }
}

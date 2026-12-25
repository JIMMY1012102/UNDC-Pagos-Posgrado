<?php

namespace App\Modules\Catalogo\Services;

use App\Modules\Catalogo\Contracts\PreciosOficiales;
use App\Modules\Sispagos\Queries\LeerConceptosPublicados;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Importes oficiales publicados, nunca importes enviados por el navegador. */
final class CalcularPrecioOficialConcepto implements PreciosOficiales
{
    public function __construct(private readonly LeerConceptosPublicados $catalog) {}

    public function calcularPrecioDeConcepto(int $id, int $quantity): ?array
    {
        return $this->calcularPreciosPorIds([$id], $quantity)[$id] ?? null;
    }

    /** Resolve a complete catalog page in two queries. */
    public function calcularPreciosPorIds(array $ids, int $quantity = 1): array
    {
        if ($quantity < 1 || $quantity > 20) return [];
        $items = $this->catalog->buscarConceptosParaCotizar($ids);

        return $this->calcularPreciosDePublicaciones($items, $quantity);
    }

    /** Cotiza publicaciones ya leídas, sin repetir el join del catálogo. */
    public function calcularPreciosDePublicaciones(Collection $items, int $quantity = 1): array
    {
        if ($quantity < 1 || $quantity > 20) return [];
        $ids = $items->pluck('catalog_item_id')->all();
        $versions = DB::table('tienda_versiones_tarifas')->whereIn('concepto_catalogo_id', $ids)
            ->where('esta_aprobado', true)->whereNotNull('referencia_aprobacion')
            ->where('referencia_aprobacion', '<>', '')->where('moneda', 'PEN')
            ->where('vigente_desde', '<=', now())
            ->where(fn ($q) => $q->whereNull('vigente_hasta')->orWhere('vigente_hasta', '>', now()))->get()->groupBy('concepto_catalogo_id');
        $result = [];
        foreach ($items as $item) {
            $id = (int) $item->catalog_item_id;
            $result[$id] = $this->elegirPrecioVigente((int) $id, $quantity, $item, $versions->get($id) ?? collect());
        }
        return $result;
    }

    private function elegirPrecioVigente(int $id, int $quantity, object $item, \Illuminate\Support\Collection $prices): ?array
    {
        if ($item->requires_eligibility_check) return null;
        // Una tarifa vigente inequívoca; no escoger arbitrariamente entre aprobaciones.
        if ($prices->count() > 1) {
            return null;
        }
        // El catálogo institucional ya contiene importes oficiales. Una versión
        // aprobada vigente puede sustituirlos; no se exige duplicar su aprobación.
        $amount = $prices->isNotEmpty()
            ? (string) $prices->first()->monto
            : (string) ($item->reference_amount ?? $item->legacy_base_amount);
        if (! preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D', $amount)) {
            return null;
        }
        [$whole, $fraction] = array_pad(explode('.', $amount), 2, '');
        $cents = (int) $whole * 100 + (int) str_pad($fraction, 2, '0');
        if ($cents <= 0) {
            return null;
        }
        return [
            'catalog_item_id' => $id, 'concept_code' => (string) $item->codigo_concepto,
            'concept_name' => (string) $item->name, 'legacy_concept_id' => (int) $item->legacy_concept_id,
            'legacy_office_id' => (int) $item->legacy_office_id, 'quantity' => $quantity,
            'unit_cents' => $cents, 'total_cents' => $cents * $quantity,
        ];
    }
}

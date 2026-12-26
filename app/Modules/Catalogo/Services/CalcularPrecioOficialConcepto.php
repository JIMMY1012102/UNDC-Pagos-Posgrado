<?php

namespace App\Modules\Catalogo\Services;

use App\Modules\Catalogo\Contracts\PreciosOficiales;
use App\Modules\Sispagos\Queries\LeerConceptosPublicados;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Importes oficiales publicados, nunca importes enviados por el navegador. */
final class CalcularPrecioOficialConcepto implements PreciosOficiales
{
    public function __construct(private readonly LeerConceptosPublicados $leerConceptosPublicados) {}

    public function calcularPrecioDeConcepto(int $idConcepto, int $cantidad): ?array
    {
        return $this->calcularPreciosPorIds([$idConcepto], $cantidad)[$idConcepto] ?? null;
    }

    /** Resolve a complete catalog page in two queries. */
    public function calcularPreciosPorIds(array $idsConceptos, int $cantidad = 1): array
    {
        if ($cantidad < 1 || $cantidad > 20) return [];
        $conceptos = $this->leerConceptosPublicados->buscarConceptosParaCotizar($idsConceptos);

        return $this->calcularPreciosDePublicaciones($conceptos, $cantidad);
    }

    /** Cotiza publicaciones ya leídas, sin repetir el join del catálogo. */
    public function calcularPreciosDePublicaciones(Collection $conceptos, int $cantidad = 1): array
    {
        if ($cantidad < 1 || $cantidad > 20) return [];
        $idsConceptos = $conceptos->pluck('catalog_item_id')->all();
        $tarifasPorConcepto = DB::table('tienda_versiones_tarifas')->whereIn('concepto_catalogo_id', $idsConceptos)
            ->where('esta_aprobado', true)->whereNotNull('referencia_aprobacion')
            ->where('referencia_aprobacion', '<>', '')->where('moneda', 'PEN')
            ->where('vigente_desde', '<=', now())
            ->where(fn ($q) => $q->whereNull('vigente_hasta')->orWhere('vigente_hasta', '>', now()))->get()->groupBy('concepto_catalogo_id');
        $precios = [];
        foreach ($conceptos as $concepto) {
            $idConcepto = (int) $concepto->catalog_item_id;
            $precios[$idConcepto] = $this->elegirPrecioVigente((int) $idConcepto, $cantidad, $concepto, $tarifasPorConcepto->get($idConcepto) ?? collect());
        }
        return $precios;
    }

    private function elegirPrecioVigente(int $idConcepto, int $cantidad, object $concepto, \Illuminate\Support\Collection $tarifasVigentes): ?array
    {
        if ($concepto->requires_eligibility_check) return null;
        // Una tarifa vigente inequívoca; no escoger arbitrariamente entre aprobaciones.
        if ($tarifasVigentes->count() > 1) {
            return null;
        }
        // El catálogo institucional ya contiene importes oficiales. Una versión
        // aprobada vigente puede sustituirlos; no se exige duplicar su aprobación.
        $monto = $tarifasVigentes->isNotEmpty()
            ? (string) $tarifasVigentes->first()->monto
            : (string) ($concepto->reference_amount ?? $concepto->legacy_base_amount);
        if (! preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D', $monto)) {
            return null;
        }
        [$soles, $decimales] = array_pad(explode('.', $monto), 2, '');
        $centimos = (int) $soles * 100 + (int) str_pad($decimales, 2, '0');
        if ($centimos <= 0) {
            return null;
        }
        return [
            'catalog_item_id' => $idConcepto, 'concept_code' => (string) $concepto->codigo_concepto,
            'concept_name' => (string) $concepto->name, 'legacy_concept_id' => (int) $concepto->legacy_concept_id,
            'legacy_office_id' => (int) $concepto->legacy_office_id, 'quantity' => $cantidad,
            'unit_cents' => $centimos, 'total_cents' => $centimos * $cantidad,
        ];
    }
}

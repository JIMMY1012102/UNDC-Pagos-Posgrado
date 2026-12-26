<?php

namespace App\Modules\Sispagos\Queries;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use App\Modules\Catalogo\Services\NombreTramiteVisible;
use Illuminate\Support\Facades\DB;

/**
 * Read-only integration adapter for canonical SISPAGOS offices and concepts.
 * Does not assume that tm_conceptos.centro_costo is an office foreign key.
 */
final class LeerConceptosPublicados
{
    /** Offices with enabled, available publications; no institutional ID is assumed. */
    public function listarOficinas(): Collection
    {
        return $this->consultaPublicacionesDisponibles()
            ->select('office.oficina_id as id', 'office.oficina_nom as name')
            ->distinct()->orderBy('office.oficina_nom')->get();
    }

    /** @return Collection<int, object> */
    public function listarConceptosDeOficina(int $idOficina, int $limite = 50): Collection
    {
        return $this->consultaPublicacionesDisponibles()
            ->where('publication.legacy_office_id', $idOficina)
            ->orderBy('concept.concepto')
            ->limit(max(1, min($limite, 100)))
            ->get([
                'publication.id as catalog_item_id',
                'publication.slug',
                'publication.descripcion as description',
                'publication.requisitos as requirements',
                DB::raw('COALESCE(category.codigo, publication.categoria_codigo) as category'),
                'publication.categoria_id',
                'category.nombre as category_name',
                'publication.requiere_verificacion_elegibilidad as requires_eligibility_check',
                'office.oficina_id as legacy_office_id',
                'office.oficina_nom as office_name',
                'concept.id_concepto as legacy_concept_id',
                'concept.codigo_concepto',
                'concept.concepto as name',
                'concept.costo as legacy_base_amount',
            ])->map(self::nombreVisible(...));
    }

    /** Public reference data for cart lines, without approving checkout tariffs. */
    public function buscarNombresYPrecios(array $idsConceptos): Collection
    {
        return $this->consultaPublicacionesDisponibles()->whereIn('publication.id', $idsConceptos)->get([
            'publication.id as catalog_item_id', 'concept.concepto as name',
            'concept.costo as reference_amount',
        ])->map(self::nombreVisible(...));
    }

    public function buscarConceptosParaCotizar(array $idsConceptos): Collection
    {
        return $this->consultaPublicacionesDisponibles()->whereIn('publication.id', $idsConceptos)->get([
            'publication.id as catalog_item_id', 'publication.requiere_verificacion_elegibilidad as requires_eligibility_check',
            'publication.legacy_concept_id', 'publication.legacy_office_id',
            'concept.codigo_concepto', 'concept.concepto as name', 'concept.costo as reference_amount',
        ])->map(self::nombreVisible(...))->keyBy('catalog_item_id');
    }

    /** El nombre de SISPAGOS viene en MAYÚSCULAS; al comprador se le muestra bien escrito. */
    private static function nombreVisible(object $concepto): object
    {
        $concepto->name = NombreTramiteVisible::desde($concepto->name ?? '');

        return $concepto;
    }

    private function consultaPublicacionesDisponibles(): Builder
    {
        return DB::table('tienda_conceptos_catalogo as publication')
            ->leftJoin('tienda_categorias as category', function ($join): void {
                $join->on('category.id', '=', 'publication.categoria_id')
                    ->on('category.legacy_office_id', '=', 'publication.legacy_office_id');
            })
            ->join('tienda_configuracion_oficinas as settings', 'settings.legacy_office_id', '=', 'publication.legacy_office_id')
            ->join('tm_oficina as office', 'office.oficina_id', '=', 'publication.legacy_office_id')
            ->join('tm_conceptos as concept', 'concept.id_concepto', '=', 'publication.legacy_concept_id')
            ->where('settings.catalogo_habilitado', true)
            ->where('publication.esta_publicado', true)
            ->where('office.estado', 1)
            ->whereNotNull('concept.costo')
            ->where('concept.costo', '>=', 0);
    }
}

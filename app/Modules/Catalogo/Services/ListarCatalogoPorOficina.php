<?php

namespace App\Modules\Catalogo\Services;

use App\Modules\Catalogo\Contracts\NombresYPreciosCatalogo;
use App\Modules\Sispagos\Queries\LeerConceptosPublicados;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/** Lista las oficinas y los conceptos de cada una, con su precio y su foto. */
final class ListarCatalogoPorOficina implements NombresYPreciosCatalogo
{
    // Mantiene la lectura de datos antiguos hasta ejecutar la migración en cada entorno.
    private const CATEGORIAS_ANTERIORES = [
        'admission' => 'admision',
        'tuition' => 'matricula_pensiones',
        'transfers' => 'tramites',
        'certificates' => 'certificados_constancias',
        'degrees' => 'tesis_grados',
        'administrative' => 'servicios_administrativos',
    ];

    public function __construct(private readonly LeerConceptosPublicados $leerConceptosPublicados, private readonly CalcularPrecioOficialConcepto $calcularPrecioOficialConcepto) {}

    public function consultarSiCobroEnLineaEstaActivo(): array
    {
        return EstadoCobroEnLinea::consultarSiCobroEnLineaEstaActivo();
    }

    /** Resolve all cart concepts in two queries, independently of catalog pagination. */
    public function buscarNombresYPrecios(array $idsConceptos): Collection
    {
        $conceptos = $this->leerConceptosPublicados->buscarConceptosParaCotizar($idsConceptos);
        $precios = $this->calcularPrecioOficialConcepto->calcularPreciosDePublicaciones($conceptos);
        return $conceptos->mapWithKeys(static function (object $concepto) use ($precios): array {
            $precio = $precios[$concepto->catalog_item_id] ?? null;
            return [(int) $concepto->catalog_item_id => [
                'name' => (string) $concepto->name,
                'reference_amount' => $precio !== null
                    ? sprintf('%d.%02d', intdiv($precio['unit_cents'], 100), $precio['unit_cents'] % 100)
                    : number_format((float) $concepto->reference_amount, 2, '.', ''),
            ]];
        });
    }

    public function listarOficinas(): Collection
    {
        // Cache only scalar arrays: production disables unserialization of PHP classes.
        $oficinas = Cache::remember('catalogo.publico.v2.oficinas', 120, fn (): array => $this->leerConceptosPublicados->listarOficinas()
            ->map(static fn (object $oficina): array => [
                'id' => (int) $oficina->id,
                'name' => (string) $oficina->name,
            ])
            ->all());

        return collect($oficinas);
    }

    /** @return Collection<int, array<string, mixed>> */
    public function listarConceptosDeOficina(int $idOficina): Collection
    {
        $conceptos = Cache::remember("catalogo.publico.v2.oficina.{$idOficina}", 120, function () use ($idOficina): array {
            $conceptos = $this->leerConceptosPublicados->listarConceptosDeOficina($idOficina);
            $precios = $this->calcularPrecioOficialConcepto->calcularPreciosDePublicaciones($conceptos);

            return $conceptos->map(function (object $concepto) use ($precios): array {
                $precio = $precios[$concepto->catalog_item_id] ?? null;
                return [
                    'id' => (int) $concepto->catalog_item_id,
                    'slug' => (string) $concepto->slug,
                    'code' => (string) $concepto->codigo_concepto,
                    'name' => (string) $concepto->name,
                    'image_url' => BuscarFotoConcepto::buscarUrlFoto((string) $concepto->name),
                    'description' => $concepto->description,
                    'requirements' => $concepto->requirements,
                    'category' => self::CATEGORIAS_ANTERIORES[$concepto->category] ?? $concepto->category,
                    'categoria_id' => $concepto->categoria_id === null ? null : (int) $concepto->categoria_id,
                    'category_name' => $concepto->category_name,
                    'requires_eligibility_check' => (bool) $concepto->requires_eligibility_check,
                    'office' => [
                        'id' => (int) $concepto->legacy_office_id,
                        'name' => (string) $concepto->office_name,
                    ],
                    'reference_amount' => $precio !== null ? sprintf('%d.%02d', intdiv($precio['unit_cents'], 100), $precio['unit_cents'] % 100) : number_format((float) $concepto->legacy_base_amount, 2, '.', ''),
                    'orderable' => $precio !== null,
                    'orderable_reason' => $precio !== null ? null : ($concepto->requires_eligibility_check ? 'eligibility_required' : 'invalid_or_ambiguous_price'),
                ];
            })->all();
        });

        $estadoCobroEnLinea = EstadoCobroEnLinea::consultarSiCobroEnLineaEstaActivo();

        return collect($conceptos)->map(static fn (array $concepto): array => [...$concepto, ...$estadoCobroEnLinea]);
    }
}

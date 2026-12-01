<?php

namespace App\Modules\Catalogo\Services;

use App\Modules\Sispagos\Queries\PublishedCatalogQuery;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

final class CatalogService
{
    // El controlador recibe lo que pidió el navegador y llama a este servicio.
    // Aquí reunimos los datos que necesita la tienda; la búsqueda y el cálculo de precios
    // se encargan a otros servicios especializados.

    // Algunos registros todavía usan estos códigos antiguos en inglés.
    // Mientras cada entorno completa la migración, aquí se muestran con sus nombres actuales.
    private const CATEGORIAS_ANTERIORES = [
        'admission' => 'admision',
        'tuition' => 'matricula_pensiones',
        'transfers' => 'tramites',
        'certificates' => 'certificados_constancias',
        'degrees' => 'tesis_grados',
        'administrative' => 'servicios_administrativos',
    ];

    // Laravel crea estos servicios y los entrega aquí: uno busca los datos publicados
    // y el otro calcula precios. Así no repetimos esas tareas en este archivo.
    public function __construct(private readonly PublishedCatalogQuery $catalog, private readonly OrderQuoteService $prices) {}

    // Esta historia empieza en el carrito, no en la página del catálogo:
    // CartService nos entrega los IDs de los conceptos que ya agregó el usuario.
    public function referencesFor(array $ids): Collection
    {
        // Primero PublishedCatalogQuery busca en la base los conceptos publicados con esos IDs.
        // La consulta relaciona tienda_conceptos_catalogo con tm_conceptos para leer el nombre
        // y tm_conceptos.costo, que se usa como importe de referencia.
        $items = $this->catalog->quoteItems($ids);

        // Después OrderQuoteService busca si existe una tarifa aprobada y vigente para cada concepto.
        // Se procesan todos juntos para evitar una consulta repetida por cada línea del carrito.
        $quotes = $this->prices->linesForItems($items);

        // Devolvemos los datos ordenados por ID para que el carrito encuentre cada concepto.
        return $items->mapWithKeys(static function (object $item) use ($quotes): array {
            $quote = $quotes[$item->catalog_item_id] ?? null;
            return [(int) $item->catalog_item_id => [
                'name' => (string) $item->name,
                // Si hay tarifa válida, mostramos su cotización. Si no, conservamos tm_conceptos.costo
                // solo como referencia; este método no convierte ese importe en una compra autorizada.
                'reference_amount' => $quote !== null
                    ? sprintf('%d.%02d', intdiv($quote['unit_cents'], 100), $quote['unit_cents'] % 100)
                    : number_format((float) $item->reference_amount, 2, '.', ''),
            ]];
        });
    }

    public function offices(): Collection
    {
        // Historia del listado de oficinas: el navegador las solicita y el controlador nos llama.
        // Primero revisamos la caché, que es una copia temporal válida por 120 segundos.
        // Si no hay copia, PublishedCatalogQuery consulta la base de datos: relaciona las publicaciones
        // de tienda_conceptos_catalogo con tienda_configuracion_oficinas, tm_oficina y tm_conceptos.
        // Así devuelve oficinas activas con catálogo habilitado y conceptos publicados con costo registrado.
        // De cada oficina guardamos solo su ID y nombre para responder al navegador.
        $offices = Cache::remember('catalogo.publico.v2.oficinas', 120, fn (): array => $this->catalog->offices()
            ->map(static fn (object $office): array => [
                'id' => (int) $office->id,
                'name' => (string) $office->name,
            ])
            ->all());

        // Entregamos la lista al controlador, que la convertirá en la respuesta para el navegador.
        return collect($offices);
    }

    /** @return Collection<int, array<string, mixed>> */
    public function forOffice(int $officeId): Collection
    {
        // Historia del catálogo: el navegador eligió una oficina y el controlador comprobó su ID.
        // Buscamos una copia temporal exclusiva para esa oficina; si no existe, consultamos la base de datos.
        $items = Cache::remember("catalogo.publico.v2.oficina.{$officeId}", 120, function () use ($officeId): array {
            // PublishedCatalogQuery busca publicaciones de esa oficina y une:
            // tienda_conceptos_catalogo, tienda_categorias, tienda_configuracion_oficinas,
            // tm_oficina y tm_conceptos. De tm_conceptos.costo obtiene el importe base oficial.
            $items = $this->catalog->forOffice($officeId);

            // Ahora OrderQuoteService revisa tienda_versiones_tarifas.monto para hallar una tarifa
            // aprobada, en soles y vigente para cada producto; lo hace en una consulta por grupo.
            $quotes = $this->prices->linesForItems($items);

            // Con los productos y sus cotizaciones listos, preparamos los datos que verá la tienda.
            return $items->map(function (object $item) use ($quotes): array {
                $quote = $quotes[$item->catalog_item_id] ?? null;
                return [
                    'id' => (int) $item->catalog_item_id,
                    'slug' => (string) $item->slug,
                    'code' => (string) $item->codigo_concepto,
                    'name' => (string) $item->name,
                    'description' => $item->description,
                    'requirements' => $item->requirements,
                    // Si el producto conserva un código antiguo de categoría, lo convertimos al nombre actual.
                    'category' => self::CATEGORIAS_ANTERIORES[$item->category] ?? $item->category,
                    'categoria_id' => $item->categoria_id === null ? null : (int) $item->categoria_id,
                    'category_name' => $item->category_name,
                    'requires_eligibility_check' => (bool) $item->requires_eligibility_check,
                    'office' => [
                        'id' => (int) $item->legacy_office_id,
                        'name' => (string) $item->office_name,
                    ],
                    // Si hay cotización válida, mostramos su monto: puede venir de una tarifa aprobada
                    // o, si no hay una, del costo oficial tm_conceptos.costo.
                    // Si la cotización no es válida, el costo solo se muestra como referencia y no se puede pedir.
                    'reference_amount' => $quote !== null ? sprintf('%d.%02d', intdiv($quote['unit_cents'], 100), $quote['unit_cents'] % 100) : number_format((float) $item->legacy_base_amount, 2, '.', ''),
                    'orderable' => $quote !== null,
                    // La respuesta explica si falta una validación académica o si la tarifa no es válida o es ambigua.
                    'orderable_reason' => $quote !== null ? null : ($item->requires_eligibility_check ? 'eligibility_required' : 'invalid_or_ambiguous_price'),
                ];
            })->all();
        });

        // Antes de devolver los productos al controlador, agregamos dos datos comunes:
        // el estado de los precios y si la opción de continuar al checkout está habilitada.
        $status = PricingPolicy::status();

        // El controlador recibe esta colección y la envía al navegador como JSON.
        return collect($items)->map(static fn (array $item): array => [...$item, ...$status]);
    }
}

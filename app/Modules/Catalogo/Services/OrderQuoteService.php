<?php

namespace App\Modules\Catalogo\Services;

use App\Modules\Sispagos\Queries\PublishedCatalogQuery;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

// Este es el siguiente paso cuando CatalogService ya leyó productos: calcula sus importes oficiales.
// También lo reutiliza Pedidos; en ninguno de los dos recorridos se confía en precios del navegador.
final class OrderQuoteService
{
    // La consulta de catálogo permite obtener los datos oficiales de los conceptos seleccionados.
    public function __construct(private readonly PublishedCatalogQuery $catalog) {}

    // Pedidos solicita una sola línea; se reutiliza el flujo por lote y se devuelve esa línea o null.
    public function line(int $id, int $quantity): ?array
    {
        return $this->lines([$id], $quantity)[$id] ?? null;
    }

    // Cuando Pedidos pide una cotización por varios IDs, primero se valida la cantidad,
    // después se leen las publicaciones juntas y se continúa en linesForItems().
    public function lines(array $ids, int $quantity = 1): array
    {
        // El límite de cantidad protege la cotización; si no se cumple, no se consulta la base de datos.
        if ($quantity < 1 || $quantity > 20) return [];
        $items = $this->catalog->quoteItems($ids);

        return $this->linesForItems($items, $quantity);
    }

    // CatalogService llega aquí con los productos de la oficina ya consultados;
    // Pedidos también puede llamar este método si ya tiene esas publicaciones.
    // Se evita repetir la consulta del catálogo y sus JOIN.
    public function linesForItems(Collection $items, int $quantity = 1): array
    {
        // Se aplica el mismo límite aunque la llamada venga directamente de otro servicio.
        if ($quantity < 1 || $quantity > 20) return [];
        $ids = $items->pluck('catalog_item_id')->all();

        // Aquí ocurre la búsqueda del precio: se consulta tienda_versiones_tarifas y su columna monto.
        // Solo se aceptan filas aprobadas (esta_aprobado), con referencia de aprobación,
        // moneda PEN y fechas vigentes (vigente_desde/vigente_hasta).
        // Se buscan todas las tarifas de los productos juntas y se agrupan por concepto.
        $versions = DB::table('tienda_versiones_tarifas')->whereIn('concepto_catalogo_id', $ids)
            ->where('esta_aprobado', true)->whereNotNull('referencia_aprobacion')
            ->where('referencia_aprobacion', '<>', '')->where('moneda', 'PEN')
            ->where('vigente_desde', '<=', now())
            ->where(fn ($q) => $q->whereNull('vigente_hasta')->orWhere('vigente_hasta', '>', now()))->get()->groupBy('concepto_catalogo_id');
        $result = [];

        // Cada producto pasa a resolve(), que decide si tiene una cotización válida;
        // el resultado se guarda bajo su ID para que el servicio que llamó pueda encontrarlo.
        foreach ($items as $item) {
            $id = (int) $item->catalog_item_id;
            $result[$id] = $this->resolve((int) $id, $quantity, $item, $versions->get($id) ?? collect());
        }
        return $result;
    }

    private function resolve(int $id, int $quantity, object $item, \Illuminate\Support\Collection $prices): ?array
    {
        // La resolución termina sin cotización si el concepto requiere validación académica externa.
        if ($item->requires_eligibility_check) return null;

        // Una tarifa vigente inequívoca; no escoger arbitrariamente entre aprobaciones.
        if ($prices->count() > 1) {
            return null;
        }

        // Si hay una sola tarifa válida, se toma tienda_versiones_tarifas.monto.
        // Si no hay una, se usa el importe oficial tm_conceptos.costo que llegó como reference_amount.
        // Si hay varias, el sistema no adivina cuál elegir y devuelve null.
        $amount = $prices->isNotEmpty()
            ? (string) $prices->first()->monto
            : (string) ($item->reference_amount ?? $item->legacy_base_amount);

        // Antes de usar el importe, se comprueba que sea un número positivo con máximo dos decimales.
        // Luego se convierte a céntimos enteros (por ejemplo, 12.50 pasa a 1250) para evitar
        // errores de redondeo al multiplicar precios y cantidades.
        if (! preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D', $amount)) {
            return null;
        }
        [$whole, $fraction] = array_pad(explode('.', $amount), 2, '');
        $cents = (int) $whole * 100 + (int) str_pad($fraction, 2, '0');
        if ($cents <= 0) {
            return null;
        }

        // Si todo es válido, se devuelve esta cotización en céntimos a CatalogService o Pedidos.
        // Ese resultado permite calcular cantidades y totales sin volver a confiar en el navegador.
        return [
            'catalog_item_id' => $id, 'concept_code' => (string) $item->codigo_concepto,
            'concept_name' => (string) $item->name, 'legacy_concept_id' => (int) $item->legacy_concept_id,
            'legacy_office_id' => (int) $item->legacy_office_id, 'quantity' => $quantity,
            'unit_cents' => $cents, 'total_cents' => $cents * $quantity,
        ];
    }
}

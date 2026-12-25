<?php

namespace App\Modules\Tesoreria\Queries;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Métricas agregadas de pedidos: solo conteos y sumas, sin datos personales. */
final class CalcularTotalesTesoreria
{
    public const DAYS = 14;

    public function calcularTotalesDePedidos(): array
    {
        $byStatus = DB::table('tienda_pedidos')->selectRaw('estado, COUNT(*) as total')
            ->groupBy('estado')->pluck('total', 'estado')->map(fn ($n) => (int) $n);

        return [
            'by_status' => $byStatus->sortKeys()->all(),
            'orders' => $byStatus->sum(),
            'paid_amount' => number_format((float) DB::table('tienda_pedidos')->where('estado', 'paid')->sum('monto_total'), 2, '.', ''),
            'top_concepts' => $this->listarConceptosMasPedidos(),
            'by_day' => $this->contarPedidosPorDia(),
        ];
    }

    private function listarConceptosMasPedidos(): array
    {
        return DB::table('tienda_detalles_pedido')
            ->selectRaw('codigo_concepto, concepto_nombre, SUM(cantidad) as total')
            ->groupBy('codigo_concepto', 'concepto_nombre')
            ->orderByDesc('total')->orderBy('codigo_concepto')
            ->limit(5)->get()
            ->map(fn ($row) => ['code' => $row->codigo_concepto, 'name' => $row->concepto_nombre, 'total' => (int) $row->total])
            ->all();
    }

    private function contarPedidosPorDia(): array
    {
        $from = Carbon::today()->subDays(self::DAYS - 1);
        $counts = DB::table('tienda_pedidos')->where('created_at', '>=', $from)
            ->selectRaw('DATE(created_at) as dia, COUNT(*) as total')
            ->groupBy('dia')->pluck('total', 'dia');

        $days = [];
        for ($i = 0; $i < self::DAYS; $i++) {
            $day = $from->copy()->addDays($i)->toDateString();
            $days[$day] = (int) ($counts[$day] ?? 0);
        }

        return $days;
    }
}

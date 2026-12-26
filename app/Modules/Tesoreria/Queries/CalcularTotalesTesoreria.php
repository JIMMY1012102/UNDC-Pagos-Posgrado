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
        $totalesPorEstado = DB::table('tienda_pedidos')->selectRaw('estado, COUNT(*) as total')
            ->groupBy('estado')->pluck('total', 'estado')->map(fn ($total) => (int) $total);

        return [
            'by_status' => $totalesPorEstado->sortKeys()->all(),
            'orders' => $totalesPorEstado->sum(),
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
            ->map(fn ($concepto) => ['code' => $concepto->codigo_concepto, 'name' => $concepto->concepto_nombre, 'total' => (int) $concepto->total])
            ->all();
    }

    private function contarPedidosPorDia(): array
    {
        $desde = Carbon::today()->subDays(self::DAYS - 1);
        $totalesPorDia = DB::table('tienda_pedidos')->where('created_at', '>=', $desde)
            ->selectRaw('DATE(created_at) as dia, COUNT(*) as total')
            ->groupBy('dia')->pluck('total', 'dia');

        $pedidosPorDia = [];
        for ($i = 0; $i < self::DAYS; $i++) {
            $dia = $desde->copy()->addDays($i)->toDateString();
            $pedidosPorDia[$dia] = (int) ($totalesPorDia[$dia] ?? 0);
        }

        return $pedidosPorDia;
    }
}

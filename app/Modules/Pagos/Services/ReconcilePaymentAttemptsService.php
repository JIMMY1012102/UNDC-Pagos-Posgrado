<?php

namespace App\Modules\Pagos\Services;

use Illuminate\Support\Facades\DB;

final class ReconcilePaymentAttemptsService
{
    public function __construct(private readonly VerifyPaymentService $verifier) {}

    public function run(): array
    {
        $counts = ['verified' => 0, 'uncertain' => 0, 'failed_queries' => 0];
        $limit = now()->subMinutes((int) config('payments.attempt_reconcile_after_minutes', 30));

        DB::table('tienda_intentos_pago')
            ->whereIn('estado', ['initiated', 'pending_verification', 'uncertain'])
            ->where('iniciado_en', '<', $limit)
            ->orderBy('id')
            ->chunkById(100, function ($attempts) use (&$counts): void {
                foreach ($attempts as $attempt) {
                    if ($attempt->referencia_sesion_proveedor === null) {
                        if ($attempt->estado !== 'uncertain') {
                            DB::table('tienda_intentos_pago')->where('id', $attempt->id)->update([
                                'estado' => 'uncertain',
                                'updated_at' => now(),
                            ]);
                        }

                        $counts['uncertain']++;

                        continue;
                    }

                    $res = $this->verifier->verify((int) $attempt->id, 'reconciliation');

                    if ($res['result'] === 'query_failed') {
                        $counts['failed_queries']++;
                    } else {
                        $counts['verified']++;
                    }
                }
            });

        return $counts;
    }
}

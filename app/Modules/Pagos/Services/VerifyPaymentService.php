<?php

namespace App\Modules\Pagos\Services;

use App\Modules\Pagos\Contracts\PaymentGateway;
use App\Modules\Pagos\Enums\TransactionStatus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class VerifyPaymentService
{
    public function __construct(
        private readonly PaymentGateway $gateway,
        private readonly ApplyVerifiedPaymentService $apply,
    ) {}

    public function verify(int $attemptId, string $source): array
    {
        $lock = Cache::lock("pagos:verificar:{$attemptId}", 30);

        if (! $lock->get()) {
            return ['result' => 'busy', 'transaction_id' => null];
        }

        try {
            return $this->verifyWithLock($attemptId, $source);
        } finally {
            $lock->release();
        }
    }

    private function verifyWithLock(int $attemptId, string $source): array
    {
        $attempt = DB::table('tienda_intentos_pago')->where('id', $attemptId)->first();

        if (! $attempt) {
            throw new InvalidArgumentException('El intento de pago no existe.');
        }

        if ($attempt->referencia_sesion_proveedor === null) {
            return ['result' => 'no_session', 'transaction_id' => null];
        }

        try {
            $r = $this->gateway->queryStatus($attempt->referencia_sesion_proveedor);
        } catch (\Throwable) {
            return ['result' => 'query_failed', 'transaction_id' => null];
        }

        $status = TransactionStatus::fromProviderState($r->providerState);

        if ($status->isPayable() && ($r->amountCents === null || $r->currency === null)) {
            $status = TransactionStatus::Uncertain;
        }

        $attemptStatus = match ($status) {
            TransactionStatus::Authorized, TransactionStatus::Settled => 'authorized',
            TransactionStatus::Declined => 'declined',
            TransactionStatus::Expired => 'expired',
            TransactionStatus::Cancelled => 'cancelled',
            TransactionStatus::PendingVerification => 'pending_verification',
            TransactionStatus::Reversed, TransactionStatus::Invalid, TransactionStatus::Uncertain => 'uncertain',
        };
        $attemptUpdate = [
            'estado' => $attemptStatus,
            'updated_at' => now(),
        ];

        if (in_array($attemptStatus, ['authorized', 'declined', 'expired', 'cancelled'], true)
            && $attempt->finalizado_en === null) {
            $attemptUpdate['finalizado_en'] = now();
        }

        DB::transaction(function () use ($attemptId, $attemptUpdate): void {
            $currentAttempt = DB::table('tienda_intentos_pago')
                ->where('id', $attemptId)
                ->lockForUpdate()
                ->first();

            if (! $currentAttempt) {
                throw new InvalidArgumentException('El intento de pago no existe.');
            }

            if (! in_array($currentAttempt->estado, ['authorized', 'declined', 'expired', 'cancelled'], true)) {
                DB::table('tienda_intentos_pago')->where('id', $attemptId)->update($attemptUpdate);
            }
        });

        if ($r->transactionReference === null) {
            return ['result' => 'no_transaction', 'transaction_id' => null];
        }

        $transactionId = DB::transaction(function () use ($attempt, $attemptId, $r, $status, $source): int {
            $transaction = DB::table('tienda_transacciones_pago')
                ->where('proveedor', $attempt->proveedor)
                ->where('referencia_transaccion_proveedor', $r->transactionReference)
                ->lockForUpdate()
                ->first();

            $cents = $r->amountCents ?? 0;
            $values = [
                'pedido_id' => $attempt->pedido_id,
                'intento_pago_id' => $attemptId,
                'proveedor' => $attempt->proveedor,
                'referencia_transaccion_proveedor' => $r->transactionReference,
                'estado' => $status->value,
                'monto' => sprintf('%d.%02d', intdiv($cents, 100), $cents % 100),
                'moneda' => $r->currency ?? $attempt->moneda,
                'evidence_digest' => $r->responseDigest,
                'updated_at' => now(),
            ];

            if ($status !== TransactionStatus::Uncertain) {
                $values = array_merge($values, [
                    'verificado_en' => now(),
                    'fuente_verificacion' => 'server_query:'.$source,
                ]);
            }

            if (! $transaction) {
                $values['observado_en'] = now();
                $values['created_at'] = now();

                return (int) DB::table('tienda_transacciones_pago')->insertGetId($values);
            }

            DB::table('tienda_transacciones_pago')->where('id', $transaction->id)->update($values);

            return (int) $transaction->id;
        });

        if ($status->isPayable()) {
            $res = $this->apply->apply($transactionId);

            return ['result' => $res['result'], 'transaction_id' => $transactionId];
        }

        return ['result' => $status->value, 'transaction_id' => $transactionId];
    }
}

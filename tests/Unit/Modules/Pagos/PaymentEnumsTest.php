<?php

namespace Tests\Unit\Modules\Pagos;

use App\Modules\Pagos\Enums\EstadoIntentoPago;
use App\Modules\Pagos\Enums\TipoIncidenciaPago;
use App\Modules\Pagos\Enums\EstadoCobroPasarela;
use PHPUnit\Framework\TestCase;

class PaymentEnumsTest extends TestCase
{
    public function test_attempt_status_matches_the_existing_database_default(): void
    {
        $this->assertSame('initiated', EstadoIntentoPago::Initiated->value);
    }

    public function test_transaction_status_matches_the_existing_database_default(): void
    {
        $this->assertSame('pending_verification', EstadoCobroPasarela::PendingVerification->value);
    }

    public function test_uncertain_status_is_never_payable(): void
    {
        $this->assertFalse(EstadoCobroPasarela::Uncertain->estaCobrado());
    }

    public function test_incident_kinds_match_the_existing_schema_documentation(): void
    {
        $this->assertSame([
            'duplicate_charge',
            'uncertain',
            'mismatch',
            'late_payment',
        ], array_map(
            static fn (TipoIncidenciaPago $kind): string => $kind->value,
            TipoIncidenciaPago::cases(),
        ));
    }
    public function test_decimal_amount_parser_accepts_zero_to_two_fractional_digits(): void
    {
        $this->assertSame(15000, \App\Modules\Pagos\Services\MarcarPedidoPagado::convertirACentimos('150'));
        $this->assertSame(15050, \App\Modules\Pagos\Services\MarcarPedidoPagado::convertirACentimos('150.5'));
        $this->assertSame(15000, \App\Modules\Pagos\Services\MarcarPedidoPagado::convertirACentimos('150.00'));
    }

    public function test_decimal_amount_parser_rejects_more_than_two_decimals_and_negative_values(): void
    {
        try {
            \App\Modules\Pagos\Services\MarcarPedidoPagado::convertirACentimos('150.001');
            $this->fail('Amounts with more than two decimal places must be rejected.');
        } catch (\InvalidArgumentException) {
            $this->assertTrue(true);
        }

        $this->expectException(\InvalidArgumentException::class);
        \App\Modules\Pagos\Services\MarcarPedidoPagado::convertirACentimos('-0.01');
    }


}

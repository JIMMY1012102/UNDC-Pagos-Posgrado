<?php

namespace Tests\Fixtures;

use App\Modules\Pagos\Contracts\PasarelaPago;
use App\Modules\Pagos\Data\DatosAvisoPasarela;
use App\Modules\Pagos\Data\FormularioPagoListo;
use App\Modules\Pagos\Data\DatosParaPrepararFormulario;
use App\Modules\Pagos\Data\RespuestaCobroPasarela;

final class FakePaymentGateway implements PasarelaPago
{
    public int $createCalls = 0;
    public bool $failCreate = false;
    public ?RespuestaCobroPasarela $nextStatus = null;
    public ?DatosAvisoPasarela $nextNotification = null;

    public function nombrePasarela(): string
    {
        return 'fake';
    }

    public function armarFormulario(DatosParaPrepararFormulario $request): FormularioPagoListo
    {
        $this->createCalls++;

        if ($this->failCreate) {
            throw new \RuntimeException('fallo simulado');
        }

        return new FormularioPagoListo('FAKE-'.$request->claveDelIntento, [
            'form' => 'fake',
            'amount_cents' => $request->montoCentimos,
        ]);
    }

    public function consultarCobro(string $sessionReference): RespuestaCobroPasarela
    {
        return $this->nextStatus ?? throw new \RuntimeException('sin estado simulado');
    }

    public function leerAviso(array $payload, array $headers): ?DatosAvisoPasarela
    {
        return $this->nextNotification;
    }
}

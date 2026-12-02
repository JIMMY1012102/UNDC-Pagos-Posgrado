<?php

namespace Tests\Fixtures;

use App\Modules\Pagos\Contracts\PaymentGateway;
use App\Modules\Pagos\Data\NotificationReference;
use App\Modules\Pagos\Data\PaymentSession;
use App\Modules\Pagos\Data\PaymentSessionRequest;
use App\Modules\Pagos\Data\ProviderStatusResult;

final class FakePaymentGateway implements PaymentGateway
{
    public int $createCalls = 0;
    public bool $failCreate = false;
    public ?ProviderStatusResult $nextStatus = null;
    public ?NotificationReference $nextNotification = null;

    public function name(): string
    {
        return 'fake';
    }

    public function createSession(PaymentSessionRequest $request): PaymentSession
    {
        $this->createCalls++;

        if ($this->failCreate) {
            throw new \RuntimeException('fallo simulado');
        }

        return new PaymentSession('FAKE-'.$request->attemptKey, [
            'form' => 'fake',
            'amount_cents' => $request->amountCents,
        ]);
    }

    public function queryStatus(string $sessionReference): ProviderStatusResult
    {
        return $this->nextStatus ?? throw new \RuntimeException('sin estado simulado');
    }

    public function parseNotification(array $payload, array $headers): ?NotificationReference
    {
        return $this->nextNotification;
    }
}

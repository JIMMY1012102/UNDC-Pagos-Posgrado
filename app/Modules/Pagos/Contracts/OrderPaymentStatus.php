<?php

namespace App\Modules\Pagos\Contracts;

use Illuminate\Database\Query\Builder;

interface OrderPaymentStatus
{
    public function blockedOrderIds(array $ids): array;

    public function unresolvedOrderIds(array $ids): array;

    public function canModify(int $orderId): bool;

    public function hasUnresolvedPayment(int $orderId): bool;

    public function excludeOrdersWithUnresolvedPayments(Builder $orders): Builder;
}

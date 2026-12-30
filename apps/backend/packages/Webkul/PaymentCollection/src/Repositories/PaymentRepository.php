<?php

namespace Webkul\PaymentCollection\Repositories;

use Webkul\Core\Eloquent\Repository;
use Webkul\Sales\Models\Order;

class PaymentRepository extends Repository
{
    public function model(): string
    {
        return 'Webkul\\PaymentCollection\\Models\\Payment';
    }

    public function getDealerLedger(int $shopId)
    {
        return $this->model
            ->where('shop_id', $shopId)
            ->orderBy('payment_date', 'desc')
            ->get();
    }

    public function getOutstandingBalance(int $shopId): float
    {
        $orderIds = $this->model
            ->where('shop_id', $shopId)
            ->pluck('order_id')
            ->unique();

        if ($orderIds->isEmpty()) {
            return 0.0;
        }

        $totalOrderAmount = Order::whereIn('id', $orderIds)
            ->sum('base_grand_total');

        $totalPaid = $this->model
            ->where('shop_id', $shopId)
            ->sum('amount');

        return max(0.0, $totalOrderAmount - $totalPaid);
    }
}

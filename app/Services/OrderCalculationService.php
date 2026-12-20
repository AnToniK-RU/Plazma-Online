<?php

namespace App\Services;

use App\Models\Order;

class OrderCalculationService
{
    /**
     * Общая сумма заказа в копейках.
     * В сумму входят только подобранные позиции с установленной ценой.
     */
    public function totalKopecks(Order $order): int
    {
        return (int) $order->items()
            ->reorder()
            ->where('matching_status', 'matched')
            ->whereNotNull('unit_price_kopecks')
            ->selectRaw('COALESCE(SUM(quantity * unit_price_kopecks), 0) as total')
            ->value('total');
    }

    /**
     * Количество подобранных позиций.
     */
    public function matchedItemsCount(Order $order): int
    {
        return $order->items()
            ->reorder()
            ->where('matching_status', 'matched')
            ->count();
    }

    /**
     * Количество позиций, ожидающих подбора.
     */
    public function pendingItemsCount(Order $order): int
    {
        return $order->items()
            ->reorder()
            ->where('matching_status', 'pending')
            ->count();
    }

    /**
     * Общее количество позиций.
     */
    public function itemsCount(Order $order): int
    {
        return $order->items()
            ->reorder()
            ->count();
    }
}
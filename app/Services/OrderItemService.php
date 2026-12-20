<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderItemService
{
    /**
     * Сохраняет подбор и параметры позиции. Статус подбора вычисляется:
     * позиция подобрана, если указаны товар поставщика и цена.
     *
     * @param  array{supplier_name: ?string, supplier_sku: ?string, quantity: int, unit_price_kopecks: ?int, shipping_eta: ?string}  $data
     * @return bool true, если что-то изменилось
     */
    public function update(
        Order $order,
        OrderItem $item,
        array $data,
        string $actorType = 'manager',
        ?string $actorLabel = null
    ): bool {
        return DB::transaction(function () use ($order, $item, $data, $actorType, $actorLabel) {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($order->processing_status !== 'processing') {
                throw ValidationException::withMessages([
                    'items' => 'Позиции можно менять только пока заказ в обработке.',
                ]);
            }

            $item = OrderItem::query()
                ->where('order_id', $order->id)
                ->findOrFail($item->id);

            $new = [
                'supplier_name' => $data['supplier_name'],
                'supplier_sku' => $data['supplier_sku'],
                'quantity' => $data['quantity'],
                'unit_price_kopecks' => $data['unit_price_kopecks'],
                'shipping_eta' => $data['shipping_eta'],
            ];

            $new['matching_status'] = ($new['supplier_name'] !== null && $new['unit_price_kopecks'] !== null)
                ? 'matched'
                : 'pending';

            $oldChanged = [];
            $newChanged = [];

            foreach ($new as $field => $value) {
                if ($item->{$field} !== $value) {
                    $oldChanged[$field] = $item->{$field};
                    $newChanged[$field] = $value;
                }
            }

            if ($newChanged === []) {
                return false;
            }

            $item->update($new);

            $order->version++;
            $order->save();

            $order->events()->create([
                'event_type' => 'item_updated',
                'description' => 'Изменена позиция: ' . $item->client_name,
                'old_values' => ['item_id' => $item->id] + $oldChanged,
                'new_values' => ['item_id' => $item->id] + $newChanged,
                'actor_type' => $actorType,
                'actor_label' => $actorLabel,
            ]);

            return true;
        });
    }
}
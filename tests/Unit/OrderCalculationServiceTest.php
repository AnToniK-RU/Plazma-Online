<?php

namespace Tests\Unit;

use App\Models\DemoClient;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\OrderCalculationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderCalculationServiceTest extends TestCase
{
    use RefreshDatabase;

    private function createOrder(): Order
    {
        $client = DemoClient::create([
            'slug' => 'test-client',
            'name' => 'Тестовый клиент',
        ]);

        return Order::create([
            'demo_client_id' => $client->id,
            'number' => 'TEST-001',
            'currency' => 'RUB',
            'processing_status' => 'received',
            'payment_status' => 'unpaid',
        ]);
    }

    public function test_it_calculates_order_total_using_only_matched_items(): void
    {
        $order = $this->createOrder();

        OrderItem::create([
            'order_id' => $order->id,
            'client_name' => 'Тестовая позиция 1',
            'matching_status' => 'matched',
            'quantity' => 2,
            'unit' => 'шт.',
            'unit_price_kopecks' => 15000,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'client_name' => 'Тестовая позиция 2',
            'matching_status' => 'pending',
            'quantity' => 5,
            'unit' => 'шт.',
            'unit_price_kopecks' => null,
        ]);

        $service = app(OrderCalculationService::class);

        $this->assertSame(30000, $service->totalKopecks($order));
        $this->assertSame(1, $service->matchedItemsCount($order));
        $this->assertSame(1, $service->pendingItemsCount($order));
        $this->assertSame(2, $service->itemsCount($order));
    }

    public function test_it_returns_zero_when_order_has_no_matched_items(): void
    {
        $order = $this->createOrder();

        OrderItem::create([
            'order_id' => $order->id,
            'client_name' => 'Ожидающая позиция',
            'matching_status' => 'pending',
            'quantity' => 3,
            'unit' => 'шт.',
            'unit_price_kopecks' => null,
        ]);

        $service = app(OrderCalculationService::class);

        $this->assertSame(0, $service->totalKopecks($order));
    }
}

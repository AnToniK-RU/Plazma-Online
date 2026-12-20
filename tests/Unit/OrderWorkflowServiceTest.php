<?php

namespace Tests\Unit;

use App\Models\DemoClient;
use App\Models\Order;
use App\Services\OrderWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class OrderWorkflowServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_changes_processing_status_and_creates_event(): void
    {
        $order = $this->createOrder();
        $service = app(OrderWorkflowService::class);

        $updated = $service->updateProcessingStatus($order, 'processing');

        $this->assertSame('processing', $updated->processing_status);
        $this->assertSame('unpaid', $updated->payment_status);
        $this->assertSame(2, $updated->version);

        $this->assertDatabaseHas('order_events', [
            'order_id' => $order->id,
            'event_type' => 'processing_status_changed',
        ]);
    }

    public function test_it_changes_payment_status_independently(): void
    {
        $order = $this->createOrder();
        $service = app(OrderWorkflowService::class);

        $updated = $service->updatePaymentStatus($order, 'paid');

        $this->assertSame('received', $updated->processing_status);
        $this->assertSame('paid', $updated->payment_status);
        $this->assertSame(2, $updated->version);

        $this->assertDatabaseHas('order_events', [
            'order_id' => $order->id,
            'event_type' => 'payment_status_changed',
        ]);
    }

    public function test_it_rejects_invalid_processing_transition(): void
    {
        $order = $this->createOrder();
        $service = app(OrderWorkflowService::class);

        $this->expectException(ValidationException::class);

        $service->updateProcessingStatus($order, 'completed');
    }

    public function test_it_does_not_create_event_when_status_is_unchanged(): void
    {
        $order = $this->createOrder();
        $service = app(OrderWorkflowService::class);

        $updated = $service->updateProcessingStatus($order, 'received');

        $this->assertSame(1, $updated->version);
        $this->assertDatabaseCount('order_events', 0);
    }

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
            'version' => 1,
        ]);
    }
}

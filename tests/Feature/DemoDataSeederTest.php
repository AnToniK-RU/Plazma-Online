<?php

namespace Tests\Feature;

use App\Models\DemoClient;
use App\Models\Order;
use App\Models\OrderEvent;
use App\Models\OrderItem;
use App\Services\OrderCalculationService;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoDataSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_demo_orders_with_expected_owners(): void
    {
        $this->seed(DemoDataSeeder::class);

        $orders = Order::with('demoClient')->orderBy('number')->get();

        $this->assertSame(
            ['853933', '853934', '853935', '853936'],
            $orders->pluck('number')->map(fn ($n) => (string) $n)->all()
        );

        $this->assertSame(
            ['client-1', 'client-2', 'client-2', 'client-2'],
            $orders->map(fn ($order) => $order->demoClient->slug)->all()
        );
    }

    public function test_source_order_matches_original_data(): void
    {
        $this->seed(DemoDataSeeder::class);

        $source = json_decode(
            file_get_contents(base_path('order.json')),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        $order = Order::where('number', '853933')->firstOrFail();
        $calc = app(OrderCalculationService::class);

        $this->assertSame(10, $calc->itemsCount($order));
        $this->assertSame(9, $calc->matchedItemsCount($order));
        $this->assertSame(1, $calc->pendingItemsCount($order));
        $this->assertSame(13178600, $calc->totalKopecks($order));
        $this->assertSame('unpaid', $order->payment_status);
        $this->assertSame($source['payer']['note'] ?? null, $order->payer_note);

        $pending = $order->items()->where('matching_status', 'pending')->firstOrFail();
        $this->assertNull($pending->unit_price_kopecks);
        $this->assertNull($pending->lineTotalKopecks());
    }

    public function test_demo_orders_have_expected_states(): void
    {
        $this->seed(DemoDataSeeder::class);

        $calc = app(OrderCalculationService::class);

        $ready = Order::where('number', '853934')->firstOrFail();
        $this->assertSame('offer_ready', $ready->processing_status);
        $this->assertSame(2, $calc->matchedItemsCount($ready));
        $this->assertSame(2366000, $calc->totalKopecks($ready));
        $this->assertNotNull($ready->payer_note);

        $new = Order::where('number', '853935')->firstOrFail();
        $this->assertSame('received', $new->processing_status);
        $this->assertSame(2, $calc->pendingItemsCount($new));
        $this->assertSame(0, $calc->totalKopecks($new));
    }

    public function test_completed_order_has_full_history(): void
    {
        $this->seed(DemoDataSeeder::class);

        $calc = app(OrderCalculationService::class);
        $done = Order::where('number', '853936')->firstOrFail();

        $this->assertSame('completed', $done->processing_status);
        $this->assertSame('paid', $done->payment_status);
        $this->assertSame(2, $calc->matchedItemsCount($done));
        $this->assertSame(279000, $calc->totalKopecks($done));

        $this->assertSame(
            [
                'order_created',
                'processing_status_changed',
                'processing_status_changed',
                'payment_status_changed',
                'processing_status_changed',
            ],
            $done->events()->orderBy('id')->pluck('event_type')->all()
        );
    }

    public function test_seeder_is_idempotent_and_keeps_existing_changes(): void
    {
        $this->seed(DemoDataSeeder::class);

        Order::where('number', '853933')->update(['processing_status' => 'completed']);

        $this->seed(DemoDataSeeder::class);

        $this->assertSame(2, DemoClient::count());
        $this->assertSame(4, Order::count());
        $this->assertSame(16, OrderItem::count());
        $this->assertSame(8, OrderEvent::count());
        $this->assertSame(
            'completed',
            Order::where('number', '853933')->value('processing_status')
        );
    }
}
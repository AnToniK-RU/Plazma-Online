<?php

namespace Tests\Feature;

use App\Models\DemoClient;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\OrderCalculationService;
use App\Services\OrderWorkflowService;
use App\Support\Money;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManagerItemsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DemoDataSeeder::class);
    }

    public function test_items_cannot_be_changed_outside_processing(): void
    {
        $order = $this->order('853935'); // received
        $item = $order->items()->firstOrFail();

        $this->post($this->itemUrl($order, $item), $this->payload())
            ->assertSessionHasErrors('items');

        $this->assertNull($item->fresh()->supplier_name);
    }

    public function test_manager_matches_item_and_total_is_recalculated(): void
    {
        $order = $this->toProcessing('853935');
        $item = $order->items()->firstOrFail();
        $versionBefore = $order->version;

        $this->post($this->itemUrl($order, $item), $this->payload())
            ->assertRedirect()
            ->assertSessionHas('status', 'Позиция сохранена.');

        $item->refresh();
        $this->assertSame('matched', $item->matching_status);
        $this->assertSame('DEMO-201', $item->supplier_sku);
        $this->assertSame(6, $item->quantity);
        $this->assertSame(210050, $item->unit_price_kopecks);

        $order->refresh();
        $this->assertSame($versionBefore + 1, $order->version);
        $this->assertSame('item_updated', $order->events()->latest('id')->value('event_type'));
        $this->assertSame(
            6 * 210050,
            app(OrderCalculationService::class)->totalKopecks($order)
        );
    }

    public function test_price_accepts_dot_as_decimal_separator(): void
    {
        $order = $this->toProcessing('853935');
        $item = $order->items()->firstOrFail();

        $this->post($this->itemUrl($order, $item), $this->payload(['unit_price' => '99.9']));

        $this->assertSame(9990, $item->fresh()->unit_price_kopecks);
    }

    public function test_invalid_values_are_rejected(): void
    {
        $order = $this->toProcessing('853935');
        $item = $order->items()->firstOrFail();
        $bag = 'item' . $item->id;
        $url = $this->itemUrl($order, $item);

        $this->post($url, $this->payload(['unit_price' => '0']))
            ->assertSessionHasErrorsIn($bag, 'unit_price');

        $this->post($url, $this->payload(['unit_price' => 'abc']))
            ->assertSessionHasErrorsIn($bag, 'unit_price');

        $this->post($url, $this->payload(['quantity' => 0]))
            ->assertSessionHasErrorsIn($bag, 'quantity');

        $this->assertNull($item->fresh()->unit_price_kopecks);
        $this->assertSame('pending', $item->fresh()->matching_status);
    }

    public function test_clearing_supplier_and_price_returns_item_to_pending(): void
    {
        $order = $this->toProcessing('853935');
        $item = $order->items()->firstOrFail();
        $url = $this->itemUrl($order, $item);

        $this->post($url, $this->payload());
        $this->assertSame('matched', $item->fresh()->matching_status);

        $this->post($url, $this->payload([
            'supplier_name' => '',
            'supplier_sku' => '',
            'unit_price' => '',
        ]));

        $item->refresh();
        $this->assertSame('pending', $item->matching_status);
        $this->assertNull($item->unit_price_kopecks);
        $this->assertNull($item->supplier_name);
    }

    public function test_saving_same_values_does_not_create_event(): void
    {
        $order = $this->toProcessing('853935');
        $item = $order->items()->firstOrFail();
        $url = $this->itemUrl($order, $item);

        $this->post($url, $this->payload());
        $this->post($url, $this->payload())
            ->assertSessionHas('status', 'Изменений нет.');

        $this->assertSame(
            1,
            $order->events()->where('event_type', 'item_updated')->count()
        );
    }

    public function test_item_of_another_order_returns_404(): void
    {
        $order = $this->toProcessing('853935');
        $foreign = $this->order('853934')->items()->firstOrFail();

        $this->post(
            route('demo.manager.order.item', [$order->number, $foreign->id]),
            $this->payload()
        )->assertNotFound();
    }

    public function test_offer_cannot_be_ready_while_items_are_pending(): void
    {
        $url = route('demo.manager.order.processing', '853933');

        $this->from(route('demo.manager.order', '853933'))
            ->post($url, ['processing_status' => 'offer_ready'])
            ->assertSessionHasErrors('processing_status');

        $this->assertSame('processing', $this->order('853933')->processing_status);
    }

    public function test_offer_can_be_ready_after_last_item_is_matched(): void
    {
        $order = $this->order('853933');
        $pending = $order->items()->where('matching_status', 'pending')->firstOrFail();

        $this->post($this->itemUrl($order, $pending), $this->payload())
            ->assertSessionHas('status', 'Позиция сохранена.');

        $this->post(route('demo.manager.order.processing', '853933'), [
            'processing_status' => 'offer_ready',
        ])->assertSessionHas('status', 'Статус обработки изменён.');

        $this->assertSame('offer_ready', $this->order('853933')->processing_status);
    }

    public function test_unpaid_offer_can_be_returned_to_work_and_edited(): void
    {
        $this->post(route('demo.manager.order.processing', '853934'), [
            'processing_status' => 'processing',
        ])->assertSessionHas('status', 'Статус обработки изменён.');

        $order = $this->order('853934');
        $item = $order->items()->firstOrFail();

        $this->post($this->itemUrl($order, $item), $this->payload(['unit_price' => '2100']))
            ->assertSessionHas('status', 'Позиция сохранена.');
    }

    public function test_paid_order_cannot_be_returned_to_work(): void
    {
        $this->post(route('demo.manager.order.payment', '853934'), ['payment_status' => 'paid']);

        $this->from(route('demo.manager.order', '853934'))
            ->post(route('demo.manager.order.processing', '853934'), [
                'processing_status' => 'processing',
            ])
            ->assertSessionHasErrors('processing_status');

        $this->assertSame('offer_ready', $this->order('853934')->processing_status);
    }

    public function test_client_sees_matched_item_offer(): void
    {
        $order = $this->toProcessing('853935');
        $item = $order->items()->firstOrFail();

        $this->post($this->itemUrl($order, $item), $this->payload());

        $client = DemoClient::where('slug', 'client-2')->firstOrFail();

        $this->get(route('demo.client.order', [$client, '853935']))
            ->assertOk()
            ->assertSee('Труба ПВХ DN160 SN4, 3000 мм')
            ->assertSee(Money::format(210050))
            ->assertSee('3-5 рабочих дней');
    }

    public function test_client_does_not_see_details_of_pending_item(): void
    {
        $order = $this->toProcessing('853935');
        $item = $order->items()->firstOrFail();

        $this->post($this->itemUrl($order, $item), $this->payload([
            'supplier_name' => '',
            'supplier_sku' => '',
            'unit_price' => '',
            'shipping_eta' => 'Секретный срок 7 дней',
        ]));

        $this->assertSame('pending', $item->fresh()->matching_status);

        $client = DemoClient::where('slug', 'client-2')->firstOrFail();

        $this->get(route('demo.client.order', [$client, '853935']))
            ->assertOk()
            ->assertSee('Предложения пока нет')
            ->assertDontSee('Секретный срок');
    }

    private function order(string $number): Order
    {
        return Order::where('number', $number)->firstOrFail();
    }

    private function toProcessing(string $number): Order
    {
        return app(OrderWorkflowService::class)
            ->updateProcessingStatus($this->order($number), 'processing');
    }

    private function itemUrl(Order $order, OrderItem $item): string
    {
        return route('demo.manager.order.item', [$order->number, $item->id]);
    }

    private function payload(array $override = []): array
    {
        return array_merge([
            'supplier_name' => 'Труба ПВХ DN160 SN4, 3000 мм',
            'supplier_sku' => 'DEMO-201',
            'quantity' => 6,
            'unit_price' => '2100,50',
            'shipping_eta' => '3-5 рабочих дней',
        ], $override);
    }
}
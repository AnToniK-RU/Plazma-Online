<?php

namespace Tests\Feature;

use App\Models\DemoClient;
use App\Models\Order;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ManagerOrderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DemoDataSeeder::class);
    }

    public function test_page_shows_only_allowed_actions(): void
    {
        // 853933: обработка идёт, оплата не получена.
        $this->get(route('demo.manager.order', '853933'))
            ->assertOk()
            ->assertSee('Заказ №853933')
            ->assertSee('Предложение готово')
            ->assertSee('Отменить заказ')
            ->assertSee('Отметить оплаченным')
            ->assertDontSee('Взять в работу');
    }

    public function test_manager_changes_processing_status_and_client_sees_it(): void
    {
        $before = $this->order('853935');

        $this->post(route('demo.manager.order.processing', '853935'), [
            'processing_status' => 'processing',
        ])
            ->assertRedirect(route('demo.manager.order', '853935'))
            ->assertSessionHas('status', 'Статус обработки изменён.');

        $after = $this->order('853935');
        $this->assertSame('processing', $after->processing_status);
        $this->assertSame($before->version + 1, $after->version);
        $this->assertSame(
            'processing_status_changed',
            $after->events()->latest('id')->value('event_type')
        );

        $client = DemoClient::where('slug', 'client-2')->firstOrFail();

        $this->get(route('demo.client.order', [$client, '853935']))
            ->assertOk()
            ->assertSee('Подбираем товары');
    }

    public function test_invalid_processing_transition_is_rejected_by_server(): void
    {
        $before = $this->order('853935');

        $this->from(route('demo.manager.order', '853935'))
            ->post(route('demo.manager.order.processing', '853935'), [
                'processing_status' => 'completed',
            ])
            ->assertRedirect(route('demo.manager.order', '853935'))
            ->assertSessionHasErrors('processing_status');

        $after = $this->order('853935');
        $this->assertSame('received', $after->processing_status);
        $this->assertSame($before->version, $after->version);
    }

    public function test_manager_marks_order_paid_and_client_sees_it(): void
    {
        $this->post(route('demo.manager.order.payment', '853934'), [
            'payment_status' => 'paid',
        ])->assertSessionHas('status', 'Статус оплаты изменён.');

        $this->assertSame('paid', $this->order('853934')->payment_status);
        // Статус обработки не затронут.
        $this->assertSame('offer_ready', $this->order('853934')->processing_status);

        $client = DemoClient::where('slug', 'client-2')->firstOrFail();

        $this->get(route('demo.client.order', [$client, '853934']))
            ->assertOk()
            ->assertSee('Оплачен');
    }

    public function test_paid_order_cannot_be_made_unpaid(): void
    {
        $this->from(route('demo.manager.order', '853936'))
            ->post(route('demo.manager.order.payment', '853936'), [
                'payment_status' => 'unpaid',
            ])
            ->assertSessionHasErrors('payment_status');

        $this->assertSame('paid', $this->order('853936')->payment_status);
    }

    public function test_repeated_request_does_not_duplicate_event(): void
    {
        $url = route('demo.manager.order.payment', '853934');

        $this->post($url, ['payment_status' => 'paid']);
        $this->post($url, ['payment_status' => 'paid'])
            ->assertSessionHas('status', 'Статус не изменился.');

        $this->assertSame(
            1,
            $this->order('853934')->events()
                ->where('event_type', 'payment_status_changed')
                ->count()
        );
    }

    public function test_unknown_order_returns_404(): void
    {
        $this->get(route('demo.manager.order', '000000'))->assertNotFound();
    }

    public function test_all_mutating_demo_routes_live_under_manager_prefix(): void
    {
        $mutating = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => str_starts_with($route->uri(), 'demo/'))
            ->filter(fn ($route) => array_diff($route->methods(), ['GET', 'HEAD']) !== []);

        $this->assertNotEmpty($mutating);

        foreach ($mutating as $route) {
            $this->assertStringStartsWith(
                'demo/manager/',
                $route->uri(),
                "Изменяющий маршрут {$route->uri()} находится вне кабинета менеджера."
            );
        }
    }

    public function test_client_urls_cannot_change_orders(): void
    {
        $this->post('/demo/client/2/orders/853934')->assertStatus(405);

        $this->post('/demo/client/2/orders/853934/processing-status', [
            'processing_status' => 'completed',
        ])->assertNotFound();

        $this->post('/demo/client/2/orders/853934/payment-status', [
            'payment_status' => 'paid',
        ])->assertNotFound();

        $order = $this->order('853934');
        $this->assertSame('offer_ready', $order->processing_status);
        $this->assertSame('unpaid', $order->payment_status);
    }

    private function order(string $number): Order
    {
        return Order::where('number', $number)->firstOrFail();
    }
}
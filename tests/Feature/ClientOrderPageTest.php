<?php

namespace Tests\Feature;

use App\Models\DemoClient;
use App\Models\Order;
use App\Services\OrderWorkflowService;
use App\Support\Money;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientOrderPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DemoDataSeeder::class);
    }

    public function test_client_sees_source_order_with_total_and_statuses(): void
    {
        $client = $this->client('client-1');

        $this->get(route('demo.client.order', [$client, '853933']))
            ->assertOk()
            ->assertSee('Заказ №853933')
            ->assertSee('Подбираем товары')
            ->assertSee('Не оплачен')
            ->assertSee('Ожидает подбора')
            ->assertSee(Money::format(13178600));
    }

    public function test_order_without_matched_items_does_not_look_free(): void
    {
        $client = $this->client('client-2');

        $this->get(route('demo.client.order', [$client, '853935']))
            ->assertOk()
            ->assertSee('Заявка получена')
            ->assertSee('Сумма появится после подбора');
    }

    public function test_client_cannot_open_foreign_order(): void
    {
        $first = $this->client('client-1');
        $second = $this->client('client-2');

        $this->get(route('demo.client.order', [$first, '853934']))->assertNotFound();
        $this->get(route('demo.client.order', [$second, '853933']))->assertNotFound();

        $this->get(route('demo.client.order', [$second, '853934']))->assertOk();
    }

    public function test_unknown_order_returns_404(): void
    {
        $client = $this->client('client-1');

        $this->get(route('demo.client.order', [$client, '000000']))->assertNotFound();
    }

    public function test_history_shows_import_event_of_source_order(): void
    {
        $client = $this->client('client-1');

        $this->get(route('demo.client.order', [$client, '853933']))
            ->assertOk()
            ->assertSee('История заказа')
            ->assertSee('Заявка импортирована из исходных учебных данных.');
    }

    public function test_history_shows_status_change_newest_first(): void
    {
        $client = $this->client('client-2');
        $order = Order::where('number', '853934')->firstOrFail();

        app(OrderWorkflowService::class)
            ->updateProcessingStatus($order, 'completed');

        $this->get(route('demo.client.order', [$client, '853934']))
            ->assertOk()
            ->assertSee('Предложение готово → Заказ выполнен')
            ->assertSeeInOrder([
                'Изменён статус обработки заказа.',
                'Создан демонстрационный заказ.',
            ]);
    }

    public function test_completed_paid_order_page(): void
    {
        $client = $this->client('client-2');

        $this->get(route('demo.client.order', [$client, '853936']))
            ->assertOk()
            ->assertSee('Заказ выполнен')
            ->assertSee('Оплачен')
            ->assertDontSee('Требуется ваше действие')
            ->assertSee('Отгружено 15.12.2026');
    }
	
    private function client(string $slug): DemoClient
    {
        return DemoClient::where('slug', $slug)->firstOrFail();
    }
}
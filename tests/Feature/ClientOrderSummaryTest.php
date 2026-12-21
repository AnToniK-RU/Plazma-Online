<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Services\OrderWorkflowService;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientOrderSummaryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DemoDataSeeder::class);
    }

    public function test_status_card_shows_next_step_and_stage_counter(): void
    {
        $this->get(route('demo.client.order', [2, '853935']))
            ->assertOk()
            ->assertSee('Что дальше')
            ->assertSee('Менеджер возьмёт заявку в работу')
            ->assertSee('Этап 1 из 4');
    }

    public function test_summary_shows_progress_and_preliminary_total(): void
    {
        $this->get(route('demo.client.order', [1, '853933']))
            ->assertOk()
            ->assertSee('Предварительная сумма')
            ->assertSee('Подобрано позиций')
            ->assertSee('Не подобрано позиций: 1');
    }

    public function test_cancelled_order_has_no_stage_counter(): void
    {
        $order = Order::where('number', '853935')->firstOrFail();
        app(OrderWorkflowService::class)->updateProcessingStatus($order, 'cancelled');

        $this->get(route('demo.client.order', [2, '853935']))
            ->assertOk()
            ->assertSee('Заказ отменён')
            ->assertDontSee('Этап 1 из 4')
            ->assertSee('счёт недоступен');
    }
}
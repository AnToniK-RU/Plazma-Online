<?php

namespace Tests\Feature;

use App\Models\DemoClient;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_has_three_entrances(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee(route('demo.client.orders', 1), false);
        $response->assertSee(route('demo.client.orders', 2), false);
        $response->assertSee(route('demo.manager.orders'), false);
    }

    public function test_client_cabinet_opens_by_numeric_id(): void
    {
        $client = $this->makeClient('client-1', 'Тестовый клиент');

        $response = $this->get('/demo/client/' . $client->id);

        $response->assertOk();
        $response->assertSee('Мои заказы');
        $response->assertSee('Тестовый клиент');
    }

    public function test_client_sees_only_own_orders(): void
    {
        $first = $this->makeClient('client-1', 'Клиент А');
        $second = $this->makeClient('client-2', 'Клиент Б');

        $this->makeOrder($first, 'TEST-A1');
        $this->makeOrder($second, 'TEST-B1');

        $this->get('/demo/client/' . $first->id)
            ->assertOk()
            ->assertSee('TEST-A1')
            ->assertDontSee('TEST-B1');

        $this->get('/demo/client/' . $second->id)
            ->assertOk()
            ->assertSee('TEST-B1')
            ->assertDontSee('TEST-A1');
    }

    public function test_unknown_client_and_old_slug_urls_return_404(): void
    {
        $this->makeClient('client-1', 'Тестовый клиент');

        $this->get('/demo/client/999')->assertNotFound();
        $this->get('/demo/client/client-1')->assertNotFound();
    }

    public function test_manager_sees_orders_of_all_clients(): void
    {
        $first = $this->makeClient('client-1', 'Клиент А');
        $second = $this->makeClient('client-2', 'Клиент Б');

        $this->makeOrder($first, 'TEST-A1');
        $this->makeOrder($second, 'TEST-B1');

        $this->get('/demo/manager')
            ->assertOk()
            ->assertSee('TEST-A1')
            ->assertSee('TEST-B1');
    }

    private function makeClient(string $slug, string $name): DemoClient
    {
        return DemoClient::create(['slug' => $slug, 'name' => $name]);
    }

    private function makeOrder(DemoClient $client, string $number): Order
    {
        return Order::create([
            'demo_client_id' => $client->id,
            'number' => $number,
            'currency' => 'RUB',
            'processing_status' => 'received',
            'payment_status' => 'unpaid',
            'version' => 1,
        ]);
    }
}
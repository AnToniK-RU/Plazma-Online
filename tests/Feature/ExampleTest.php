<?php

namespace Tests\Feature;

use App\Models\DemoClient;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_redirects_to_demo_client_cabinet(): void
    {
        $response = $this->get('/');

        $response->assertRedirect('/demo/client/client-1');
    }

    public function test_client_cabinet_is_available(): void
    {
        $client = DemoClient::create([
            'slug' => 'client-1',
            'name' => 'Тестовый клиент',
        ]);

        $response = $this->get('/demo/client/' . $client->slug);

        $response->assertOk();
        $response->assertSee('Мои заказы');
        $response->assertSee('Тестовый клиент');
    }

    public function test_manager_cabinet_is_available(): void
    {
        $client = DemoClient::create([
            'slug' => 'client-1',
            'name' => 'Тестовый клиент',
        ]);

        Order::create([
            'demo_client_id' => $client->id,
            'number' => 'TEST-001',
            'currency' => 'RUB',
            'processing_status' => 'received',
            'payment_status' => 'unpaid',
            'version' => 1,
        ]);

        $response = $this->get('/demo/manager');

        $response->assertOk();
        $response->assertSee('TEST-001');
        $response->assertSee('Тестовый клиент');
    }
}

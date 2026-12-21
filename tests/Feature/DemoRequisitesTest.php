<?php

namespace Tests\Feature;

use App\Models\Order;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoRequisitesTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_orders_of_client_2_have_requisites(): void
    {
        $this->seed(DemoDataSeeder::class);

        foreach (['853934', '853935', '853936'] as $number) {
            $order = Order::where('number', $number)->firstOrFail();

            $this->assertNotEmpty($order->payer_inn, "ИНН пуст у заказа {$number}");
            $this->assertNotEmpty($order->payer_kpp, "КПП пуст у заказа {$number}");
            $this->assertNotEmpty($order->payer_address, "Адрес пуст у заказа {$number}");
        }
    }

    public function test_reseed_fills_only_empty_requisites(): void
    {
        $this->seed(DemoDataSeeder::class);

        $order = Order::where('number', '853934')->firstOrFail();
        $order->update(['payer_inn' => null, 'payer_address' => 'Свой адрес']);
        $version = $order->version;

        $this->seed(DemoDataSeeder::class);

        $order->refresh();
        $this->assertNotEmpty($order->payer_inn);
        $this->assertSame('Свой адрес', $order->payer_address);
        $this->assertSame($version, $order->version);
        $this->assertSame(1, Order::where('number', '853934')->count());
    }
}
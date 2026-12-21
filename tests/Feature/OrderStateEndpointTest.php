<?php

namespace Tests\Feature;

use App\Models\Order;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderStateEndpointTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DemoDataSeeder::class);
    }

    public function test_state_returns_current_version_without_caching(): void
    {
        $version = $this->version('853934');

        $response = $this->getJson(route('demo.client.order.state', [2, '853934']))
            ->assertOk()
            ->assertExactJson(['version' => $version]);

        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }

    public function test_state_version_follows_manager_changes(): void
    {
        $before = $this->version('853934');

        $this->post(route('demo.manager.order.note', '853934'), [
            'processing_note' => 'Новый комментарий.',
        ]);

        $this->getJson(route('demo.client.order.state', [2, '853934']))
            ->assertOk()
            ->assertExactJson(['version' => $before + 1]);
    }

    public function test_state_of_foreign_order_returns_404(): void
    {
        // 853934 принадлежит клиенту 2, 853933 — клиенту 1.
        $this->getJson(route('demo.client.order.state', [1, '853934']))->assertNotFound();
        $this->getJson(route('demo.client.order.state', [2, '853933']))->assertNotFound();
    }

    public function test_state_of_unknown_order_returns_404(): void
    {
        $this->getJson(route('demo.client.order.state', [2, '000000']))->assertNotFound();
    }

    public function test_only_client_order_page_has_poller(): void
    {
        $this->get(route('demo.client.order', [2, '853934']))
            ->assertOk()
            ->assertSee('orderPoller')
            ->assertSee('Обновить сейчас');

        $this->get(route('demo.manager.order', '853934'))
            ->assertOk()
            ->assertDontSee('orderPoller');
    }

    private function version(string $number): int
    {
        return (int) Order::where('number', $number)->value('version');
    }
}
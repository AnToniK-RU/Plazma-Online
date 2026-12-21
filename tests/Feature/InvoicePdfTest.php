<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Services\OrderCalculationService;
use App\Services\OrderWorkflowService;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoicePdfTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DemoDataSeeder::class);
    }

    public function test_invoice_downloads_as_pdf(): void
    {
        $response = $this->get(route('demo.client.order.invoice', [1, '853933']))
            ->assertOk();

        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('invoice-853933.pdf', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_preliminary_invoice_lists_pending_items_and_total(): void
    {
        $html = $this->html('853933');

        $this->assertStringContainsString('DEMO-853933', $html);
        $this->assertStringContainsString(config('plazma.invoice.seller_name'), $html);
        $this->assertStringContainsString('Предварительный счёт', $html);
        $this->assertStringContainsString('Позиция 10', $html);
        $this->assertStringContainsString('ожидает подбора, в счёт и итог не включена', $html);
        $this->assertStringContainsString("131\u{00A0}786,00 руб.", $html);
        $this->assertStringContainsString("2\u{00A0}038,00", $html);
        $this->assertStringContainsString('подобранных позиций: 9 из 10', $html);
    }

    public function test_final_invoice_is_not_marked_preliminary(): void
    {
        $html = $this->html('853934');

        $this->assertStringNotContainsString('Предварительный счёт', $html);
        $this->assertStringContainsString('Итого к оплате', $html);
        $this->assertStringContainsString("23\u{00A0}660,00 руб.", $html);
        $this->assertStringContainsString('DEMO-101', $html);
    }

    public function test_invoice_unavailable_without_matched_items(): void
    {
        $this->get(route('demo.client.order.invoice', [2, '853935']))->assertNotFound();
    }

    public function test_invoice_unavailable_for_cancelled_order(): void
    {
        $order = Order::where('number', '853934')->firstOrFail();

        app(OrderWorkflowService::class)->updateProcessingStatus($order, 'cancelled');

        $this->get(route('demo.client.order.invoice', [2, '853934']))->assertNotFound();
    }

    public function test_invoice_of_foreign_order_returns_404(): void
    {
        // 853934 принадлежит клиенту 2.
        $this->get(route('demo.client.order.invoice', [1, '853934']))->assertNotFound();
    }

    public function test_client_page_shows_download_button_only_when_invoice_available(): void
    {
        $this->get(route('demo.client.order', [1, '853933']))
            ->assertOk()
            ->assertSee('Скачать счёт (PDF)')
            ->assertSee(route('demo.client.order.invoice', [1, '853933']))
            ->assertSee('Счёт предварительный');

        $this->get(route('demo.client.order', [2, '853935']))
            ->assertOk()
            ->assertDontSee('Скачать счёт (PDF)')
            ->assertSee('Счёт станет доступен');
    }

    private function html(string $number): string
    {
        $order = Order::where('number', $number)->firstOrFail()->load('items');

        return view('pdf.invoice', [
            'order' => $order,
            'totalKopecks' => app(OrderCalculationService::class)->totalKopecks($order),
            'generatedAt' => now(),
        ])->render();
    }
}
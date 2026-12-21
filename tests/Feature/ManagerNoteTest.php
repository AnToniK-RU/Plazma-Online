<?php

namespace Tests\Feature;

use App\Models\DemoClient;
use App\Models\Order;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManagerNoteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DemoDataSeeder::class);
    }

    public function test_manager_saves_note_and_client_sees_it(): void
    {
        $before = $this->order('853934');

        $this->post(route('demo.manager.order.note', '853934'), [
            'processing_note' => 'Отгрузка в пятницу, уточните адрес.',
        ])
            ->assertRedirect(route('demo.manager.order', '853934'))
            ->assertSessionHas('status', 'Комментарий сохранён.');

        $after = $this->order('853934');
        $this->assertSame('Отгрузка в пятницу, уточните адрес.', $after->processing_note);
        $this->assertSame($before->version + 1, $after->version);

        $event = $after->events()->latest('id')->first();
        $this->assertSame('note_updated', $event->event_type);
        $this->assertSame('Демонстрационный заказ.', $event->old_values['processing_note']);
        $this->assertSame('Отгрузка в пятницу, уточните адрес.', $event->new_values['processing_note']);

        $client = DemoClient::where('slug', 'client-2')->firstOrFail();

        $this->get(route('demo.client.order', [$client, '853934']))
            ->assertOk()
            ->assertSee('Отгрузка в пятницу, уточните адрес.');
    }

    public function test_same_note_does_not_change_version_or_add_event(): void
    {
        $url = route('demo.manager.order.note', '853934');
        $text = "Строка один\r\nСтрока два";

        $this->post($url, ['processing_note' => $text]);
        $saved = $this->order('853934');
        $eventsCount = $saved->events()->count();

        // Тот же текст (браузер шлёт переносы как \r\n) — ничего не меняется.
        $this->post($url, ['processing_note' => $text])
            ->assertSessionHas('status', 'Комментарий не изменился.');

        $after = $this->order('853934');
        $this->assertSame("Строка один\nСтрока два", $after->processing_note);
        $this->assertSame($saved->version, $after->version);
        $this->assertSame($eventsCount, $after->events()->count());
    }

    public function test_empty_text_clears_note(): void
    {
        $this->post(route('demo.manager.order.note', '853934'), [
            'processing_note' => '',
        ])->assertSessionHas('status', 'Комментарий сохранён.');

        $order = $this->order('853934');
        $this->assertNull($order->processing_note);

        $event = $order->events()->latest('id')->first();
        $this->assertSame('note_updated', $event->event_type);
        $this->assertSame('Комментарий менеджера удалён.', $event->description);
        $this->assertNull($event->new_values['processing_note']);
    }

    public function test_too_long_note_is_rejected(): void
    {
        $before = $this->order('853934');

        $this->from(route('demo.manager.order', '853934'))
            ->post(route('demo.manager.order.note', '853934'), [
                'processing_note' => str_repeat('а', 1001),
            ])
            ->assertRedirect(route('demo.manager.order', '853934'))
            ->assertSessionHasErrors('processing_note');

        $after = $this->order('853934');
        $this->assertSame($before->processing_note, $after->processing_note);
        $this->assertSame($before->version, $after->version);
    }

    public function test_note_can_be_edited_on_completed_order(): void
    {
        $this->post(route('demo.manager.order.note', '853936'), [
            'processing_note' => 'Спасибо за заказ.',
        ])->assertSessionHas('status', 'Комментарий сохранён.');

        $order = $this->order('853936');
        $this->assertSame('completed', $order->processing_status);
        $this->assertSame('Спасибо за заказ.', $order->processing_note);
    }

    public function test_client_url_cannot_change_note(): void
    {
        $before = $this->order('853934');

        $this->post('/demo/client/2/orders/853934/note', [
            'processing_note' => 'Взлом',
        ])->assertNotFound();

        $this->assertSame($before->processing_note, $this->order('853934')->processing_note);
    }

    private function order(string $number): Order
    {
        return Order::where('number', $number)->firstOrFail();
    }
}
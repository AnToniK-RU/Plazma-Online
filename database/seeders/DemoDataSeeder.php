<?php

namespace Database\Seeders;

use App\Models\DemoClient;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\OrderWorkflowService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DemoDataSeeder extends Seeder
{
	// Вымышленные реквизиты демонстрационного покупателя 2 (для заказов 853934–853936).
    private const DEMO_REQUISITES = [
        'payer_inn' => '7700000002',
        'payer_kpp' => '770001001',
        'payer_address' => '101000, г. Москва, ул. Демонстрационная, д. 2, офис 5',
        'payer_email' => 'client2@example.com',
    ];
    public function run(): void
    {
        DB::transaction(function () {
            $client1 = DemoClient::firstOrCreate(
                ['slug' => 'client-1'],
                ['name' => 'Демонстрационный покупатель 1']
            );

            $client2 = DemoClient::firstOrCreate(
                ['slug' => 'client-2'],
                ['name' => 'Демонстрационный покупатель 2']
            );

            $this->importSourceOrder($client1);

            $this->createDemoOrder(
                $client2,
                '853934',
                'offer_ready',
                [
                    [
                        'name' => 'Труба НПВХ SN4 DN110, 3 м',
                        'supplier' => 'Труба ПВХ DN110 SN4, 3000 мм',
                        'sku' => 'DEMO-101',
                        'quantity' => 10,
                        'price' => 203800,
                    ],
                    [
                        'name' => 'Отвод DN110 45°',
                        'supplier' => 'Отвод ПВХ DN110, 45°',
                        'sku' => 'DEMO-102',
                        'quantity' => 8,
                        'price' => 41000,
                    ],
                ]
            );

            $this->createDemoOrder(
                $client2,
                '853935',
                'received',
                [
                    [
                        'name' => 'Труба НПВХ SN4 DN160, 3 м',
                        'supplier' => null,
                        'sku' => null,
                        'quantity' => 6,
                        'price' => null,
                    ],
                    [
                        'name' => 'Тройник DN160/110 45°',
                        'supplier' => null,
                        'sku' => null,
                        'quantity' => 4,
                        'price' => null,
                    ],
                ]
            );

            // Выполненный и оплаченный заказ: проходит весь путь через workflow-сервис,
            // поэтому в истории остаются настоящие события.
            $this->createDemoOrder(
                $client2,
                '853936',
                'received',
                [
                    [
                        'name' => 'Муфта НПВХ DN110',
                        'supplier' => 'Муфта ПВХ DN110 надвижная',
                        'sku' => 'DEMO-103',
                        'quantity' => 12,
                        'price' => 18500,
                        'eta' => 'Отгружено 15.12.2026',
                    ],
                    [
                        'name' => 'Заглушка DN110',
                        'supplier' => 'Заглушка ПВХ DN110',
                        'sku' => 'DEMO-104',
                        'quantity' => 6,
                        'price' => 9500,
                        'eta' => 'Отгружено 15.12.2026',
                    ],
                ],
                ['processing', 'offer_ready', 'paid', 'completed']
            );
        });
    }

    private function importSourceOrder(DemoClient $client): void
    {
        $path = base_path('order.json');

        if (! file_exists($path)) {
            throw new RuntimeException('Не найден файл order.json в корне проекта.');
        }

        $data = json_decode(
            file_get_contents($path),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        $order = Order::firstOrCreate(
            ['number' => $data['number']],
            [
                'demo_client_id' => $client->id,
                'currency' => $data['currency'],
                'processing_status' => 'processing',
                'payment_status' => $data['paymentStatus'],
                'payer_name' => $data['payer']['name'],
                'payer_inn' => $data['payer']['inn'],
                'payer_kpp' => $data['payer']['kpp'],
                'payer_address' => $data['payer']['address'],
                'payer_email' => $data['payer']['email'],
                'payer_is_fictional' => $data['payer']['isFictional'],
                'payer_note' => $data['payer']['note'] ?? null,
                'invoice_number' => $data['invoice']['number'],
                'invoice_is_training' => $data['invoice']['isTraining'],
                'invoice_note' => $data['invoice']['note'],
                'processing_note' => $data['processingNote'] ?? null,
            ]
        );

        if (! $order->wasRecentlyCreated) {
            return;
        }

        $calculatedTotal = 0;

        foreach ($data['items'] as $index => $item) {
            OrderItem::create([
                'order_id' => $order->id,
                'source_item_id' => $item['id'],
                'sort_order' => $index,
                'client_name' => $item['clientName'],
                'matching_status' => $item['status'],
                'supplier_name' => $item['supplierName'],
                'supplier_sku' => $item['supplierSku'],
                'quantity' => $item['quantity'],
                'unit' => $item['unit'],
                'unit_price_kopecks' => $item['unitPriceKopecks'],
                'shipping_eta' => $item['shippingEta'],
            ]);

            if ($item['status'] === 'matched' && $item['unitPriceKopecks'] !== null) {
                $calculatedTotal += $item['quantity'] * $item['unitPriceKopecks'];
            }
        }

        if ($calculatedTotal !== (int) $data['totalKopecks']) {
            throw new RuntimeException(
                "Контрольная сумма заказа {$data['number']} не совпадает с order.json."
            );
        }

        $order->events()->create([
            'event_type' => 'order_imported',
            'description' => 'Заявка импортирована из исходных учебных данных.',
            'actor_type' => 'system',
            'actor_label' => 'Система',
        ]);
    }

    /**
     * @param  array<int, string>  $path  Дальнейший путь заказа через workflow-сервис:
     *                                    статусы обработки и слово «paid» для оплаты.
     */
    private function createDemoOrder(
        DemoClient $client,
        string $number,
        string $status,
        array $items,
        array $path = []
    ): void {
        $order = Order::firstOrCreate(
            ['number' => $number],
            [
                'demo_client_id' => $client->id,
                'currency' => 'RUB',
                'processing_status' => $status,
                'payment_status' => 'unpaid',
                'payer_name' => $client->name,
                'payer_is_fictional' => true,
                'payer_note' => 'Вымышленные демонстрационные реквизиты.',
                'invoice_number' => 'DEMO-' . $number,
                'invoice_is_training' => true,
                'invoice_note' => 'Учебный счёт. Не для реальных платежей.',
                'processing_note' => 'Демонстрационный заказ.',
            ] + self::DEMO_REQUISITES
        );

        if (! $order->wasRecentlyCreated) {
            // Уже существующий заказ не меняем, кроме пустых реквизитов
            // (их добавили позже, а на сервере заказы уже есть).
            $missing = array_filter(
                self::DEMO_REQUISITES,
                fn (string $value, string $field) => blank($order->{$field}),
                ARRAY_FILTER_USE_BOTH
            );

            if ($missing !== []) {
                $order->update($missing);
            }

            return;
        }

        foreach ($items as $index => $item) {
            OrderItem::create([
                'order_id' => $order->id,
                'sort_order' => $index,
                'client_name' => $item['name'],
                'matching_status' => $item['price'] === null ? 'pending' : 'matched',
                'supplier_name' => $item['supplier'],
                'supplier_sku' => $item['sku'],
                'quantity' => $item['quantity'],
                'unit' => 'шт.',
                'unit_price_kopecks' => $item['price'],
                'shipping_eta' => $item['eta'] ?? (
                    $item['price'] === null ? null : '2-3 рабочих дня после оплаты'
                ),
            ]);
        }

        $order->events()->create([
            'event_type' => 'order_created',
            'description' => 'Создан демонстрационный заказ.',
            'actor_type' => 'system',
            'actor_label' => 'Система',
        ]);

        $workflow = app(OrderWorkflowService::class);

        foreach ($path as $step) {
            if ($step === 'paid') {
                $workflow->updatePaymentStatus($order, 'paid', 'manager', 'Менеджер');
            } else {
                $workflow->updateProcessingStatus($order, $step, null, 'manager', 'Менеджер');
            }
        }
    }
}
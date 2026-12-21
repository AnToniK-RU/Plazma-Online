<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Services\OrderCalculationService;
use App\Services\OrderItemService;
use App\Services\OrderWorkflowService;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ManagerOrderController extends Controller
{
    public function show(
        Order $order,
        OrderCalculationService $calculator,
        OrderWorkflowService $workflow
    ): View {
        $order->load(['demoClient', 'items']);

        $processingNext = $workflow->allowedProcessingTransitions($order->processing_status);

        $blockers = [];
        foreach ($processingNext as $next) {
            $blockers[$next] = $workflow->processingBlocker($order, $next);
        }

        return view('demo.manager.order', [
            'order' => $order,
            'events' => $order->events()->latest('id')->get(),
            'itemsCount' => $calculator->itemsCount($order),
            'matchedCount' => $calculator->matchedItemsCount($order),
            'pendingCount' => $calculator->pendingItemsCount($order),
            'totalKopecks' => $calculator->totalKopecks($order),
            'processingNext' => $processingNext,
            'processingBlockers' => $blockers,
            'paymentNext' => $workflow->allowedPaymentTransitions($order->payment_status),
        ]);
    }

    public function updateProcessing(
        Request $request,
        Order $order,
        OrderWorkflowService $workflow
    ): RedirectResponse {
        $data = $request->validate([
            'processing_status' => ['required', 'string'],
        ]);

        // Недопустимый переход выбросит ValidationException — Laravel вернёт на страницу с ошибкой.
        $updated = $workflow->updateProcessingStatus(
            $order,
            $data['processing_status'],
            null,
            'manager',
            'Менеджер'
        );

        return redirect()
            ->route('demo.manager.order', $order->number)
            ->with('status', $updated->version === $order->version
                ? 'Статус не изменился.'
                : 'Статус обработки изменён.');
    }

    public function updatePayment(
        Request $request,
        Order $order,
        OrderWorkflowService $workflow
    ): RedirectResponse {
        $data = $request->validate([
            'payment_status' => ['required', 'string'],
        ]);

        $updated = $workflow->updatePaymentStatus(
            $order,
            $data['payment_status'],
            'manager',
            'Менеджер'
        );

        return redirect()
            ->route('demo.manager.order', $order->number)
            ->with('status', $updated->version === $order->version
                ? 'Статус не изменился.'
                : 'Статус оплаты изменён.');
    }

    public function updateItem(
        Request $request,
        Order $order,
        OrderItem $item,
        OrderItemService $items
    ): RedirectResponse {
        // Отдельный «мешок» ошибок на каждую позицию: на странице много форм.
        $data = $request->validateWithBag('item' . $item->id, [
            'supplier_name' => ['nullable', 'string', 'max:255'],
            'supplier_sku' => ['nullable', 'string', 'max:100'],
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'unit_price' => [
                'nullable',
				'bail',
                'regex:/^\d{1,7}([.,]\d{1,2})?$/',
                function (string $attribute, mixed $value, \Closure $fail) {
                    if (Money::parse($value) === 0) {
                        $fail('Цена должна быть больше нуля.');
                    }
                },
            ],
            'shipping_eta' => ['nullable', 'string', 'max:255'],
        ], [
            'supplier_name.max' => 'Название товара слишком длинное.',
            'supplier_sku.max' => 'Артикул слишком длинный.',
            'quantity.required' => 'Укажите количество.',
            'quantity.integer' => 'Количество должно быть целым числом.',
            'quantity.min' => 'Количество не может быть меньше 1.',
            'quantity.max' => 'Слишком большое количество.',
            'unit_price.regex' => 'Цена: число до 7 цифр и не больше двух знаков после запятой.',
            'shipping_eta.max' => 'Срок отгрузки слишком длинный.',
        ]);

        $changed = $items->update($order, $item, [
            'supplier_name' => $data['supplier_name'] ?? null,
            'supplier_sku' => $data['supplier_sku'] ?? null,
            'quantity' => (int) $data['quantity'],
            'unit_price_kopecks' => Money::parse($data['unit_price'] ?? null),
            'shipping_eta' => $data['shipping_eta'] ?? null,
        ], 'manager', 'Менеджер');

        return redirect()
            ->to(route('demo.manager.order', $order->number) . '#item-' . $item->id)
            ->with('status', $changed ? 'Позиция сохранена.' : 'Изменений нет.')
            ->with('saved_item', $changed ? $item->id : null);
    }
    public function updateNote(
        Request $request,
        Order $order,
        OrderWorkflowService $workflow
    ): RedirectResponse {
        $data = $request->validate([
            'processing_note' => ['nullable', 'string', 'max:1000'],
        ], [
            'processing_note.max' => 'Комментарий слишком длинный: не больше 1000 символов.',
        ]);

        $changed = $workflow->updateNote(
            $order,
            $data['processing_note'] ?? null,
            'manager',
            'Менеджер'
        );

        return redirect()
            ->route('demo.manager.order', $order->number)
            ->with('status', $changed ? 'Комментарий сохранён.' : 'Комментарий не изменился.');
    }
}
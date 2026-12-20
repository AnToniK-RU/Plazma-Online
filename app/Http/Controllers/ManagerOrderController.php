<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\OrderCalculationService;
use App\Services\OrderWorkflowService;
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
        $order->load('demoClient');

        return view('demo.manager.order', [
            'order' => $order,
            'events' => $order->events()->latest('id')->get(),
            'itemsCount' => $calculator->itemsCount($order),
            'matchedCount' => $calculator->matchedItemsCount($order),
            'pendingCount' => $calculator->pendingItemsCount($order),
            'totalKopecks' => $calculator->totalKopecks($order),
            'processingNext' => $workflow->allowedProcessingTransitions($order->processing_status),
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
}
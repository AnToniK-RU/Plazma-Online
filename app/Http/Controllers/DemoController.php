<?php

namespace App\Http\Controllers;

use App\Models\DemoClient;
use App\Models\Order;
use App\Services\OrderCalculationService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\JsonResponse;

class DemoController extends Controller
{
    public function client(
        DemoClient $client,
        OrderCalculationService $calculator
    ): View {
        $orders = $client->orders()
            ->withCount('items')
            ->latest()
            ->get();

        foreach ($orders as $order) {
            $order->total_kopecks = $calculator->totalKopecks($order);
            $order->matched_count = $calculator->matchedItemsCount($order);
            $order->pending_count = $calculator->pendingItemsCount($order);
        }

        return view('demo.client.orders', compact('client', 'orders'));
    }

    public function order(
        DemoClient $client,
        Order $order,
        OrderCalculationService $calculator
    ): View {
        $order->load('items');

        return view('demo.client.order', [
            'client' => $client,
            'order' => $order,
            'events' => $order->events()->latest('id')->get(),
            'totalKopecks' => $calculator->totalKopecks($order),
            'matchedCount' => $calculator->matchedItemsCount($order),
            'pendingCount' => $calculator->pendingItemsCount($order),
        ]);
    }

    public function manager(
        Request $request,
        OrderCalculationService $calculator
    ): View {
        // Значения фильтров берём только из известных статусов; всё остальное игнорируем.
        $processing = $request->query('processing');
        $payment = $request->query('payment');

        $processing = is_string($processing)
            && array_key_exists($processing, config('plazma.processing_statuses'))
            ? $processing
            : null;

        $payment = is_string($payment)
            && array_key_exists($payment, config('plazma.payment_statuses'))
            ? $payment
            : null;

        $orders = Order::query()
            ->with('demoClient')
            ->withCount('items')
            ->when($processing, fn ($query) => $query->where('processing_status', $processing))
            ->when($payment, fn ($query) => $query->where('payment_status', $payment))
            ->latest()
            ->get();

        foreach ($orders as $order) {
            $order->total_kopecks = $calculator->totalKopecks($order);
            $order->matched_count = $calculator->matchedItemsCount($order);
            $order->pending_count = $calculator->pendingItemsCount($order);
        }

        return view('demo.manager.orders', [
            'orders' => $orders,
            'totalOrders' => Order::count(),
            'filterProcessing' => $processing,
            'filterPayment' => $payment,
        ]);
    }
	
    /**
     * Компактный ответ для polling: только версия заказа.
     * $client нужен в сигнатуре, иначе scopeBindings() не сработает и чужой заказ откроется.
     */
    public function orderState(DemoClient $client, Order $order): JsonResponse
    {
        return response()
            ->json(['version' => $order->version])
            ->header('Cache-Control', 'no-store');
    }
}
<?php

namespace App\Http\Controllers;

use App\Models\DemoClient;
use App\Models\Order;
use App\Services\OrderCalculationService;
use Illuminate\View\View;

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

    public function manager(OrderCalculationService $calculator): View
    {
        $orders = Order::query()
            ->with('demoClient')
            ->withCount('items')
            ->latest()
            ->get();

        foreach ($orders as $order) {
            $order->total_kopecks = $calculator->totalKopecks($order);
            $order->matched_count = $calculator->matchedItemsCount($order);
            $order->pending_count = $calculator->pendingItemsCount($order);
        }

        return view('demo.manager.orders', compact('orders'));
    }
}
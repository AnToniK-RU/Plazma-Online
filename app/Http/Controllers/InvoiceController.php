<?php

namespace App\Http\Controllers;

use App\Models\DemoClient;
use App\Models\Order;
use App\Services\OrderCalculationService;
use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\Response;

class InvoiceController extends Controller
{
    /**
     * PDF-счёт формируется заново при каждом запросе.
     * $client нужен в сигнатуре, иначе scopeBindings() не сработает и чужой заказ откроется.
     */
    public function download(
        DemoClient $client,
        Order $order,
        OrderCalculationService $calculator
    ): Response {
        abort_unless($order->invoiceAvailable($calculator->matchedItemsCount($order)), 404);

        $order->load('items');

        return Pdf::loadView('pdf.invoice', [
            'order' => $order,
            'totalKopecks' => $calculator->totalKopecks($order),
            'generatedAt' => now(),
        ])
            ->setPaper('a4')
            ->download('invoice-' . $order->number . '.pdf');
    }
}
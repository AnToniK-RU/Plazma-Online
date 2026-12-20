@extends('layouts.app')

@section('title', 'Заказы — Plazma')

@section('content')
<div class="mb-8">
    <div class="text-sm text-slate-500">Рабочее пространство</div>
    <h1 class="mt-1 text-3xl font-bold">Заказы</h1>
    <p class="mt-2 text-slate-600">Все заказы клиентов</p>
</div>

<div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-xs text-slate-500">
                <tr>
                    <th class="px-5 py-4 font-medium">Заказ</th>
                    <th class="px-5 py-4 font-medium">Клиент</th>
                    <th class="px-5 py-4 font-medium">Обработка</th>
                    <th class="px-5 py-4 font-medium">Оплата</th>
                    <th class="px-5 py-4 font-medium">Позиции</th>
                    <th class="px-5 py-4 text-right font-medium">Сумма</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-slate-100">
                @forelse ($orders as $order)
                    <tr class="hover:bg-slate-50">
                        <td class="whitespace-nowrap px-5 py-4 font-semibold">
                            <a href="{{ route('demo.manager.order', $order->number) }}"
                               class="text-blue-700 hover:underline">
                                №{{ $order->number }}
                            </a>
                        </td>

                        <td class="px-5 py-4">{{ $order->demoClient->name }}</td>

                        <td class="px-5 py-4">
                            <x-status-badge type="processing" :status="$order->processing_status" />
                        </td>

                        <td class="px-5 py-4">
                            <x-status-badge type="payment" :status="$order->payment_status" />
                        </td>

                        <td class="whitespace-nowrap px-5 py-4">
                            {{ $order->matched_count }} из {{ $order->items_count }}

                            @if ($order->pending_count > 0)
                                <span class="ml-1 text-amber-700">
                                    (ожидают: {{ $order->pending_count }})
                                </span>
                            @endif
                        </td>

                        <td class="whitespace-nowrap px-5 py-4 text-right font-semibold">
                            {{ $order->matched_count > 0 ? \App\Support\Money::format($order->total_kopecks) : '—' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-5 py-10 text-center text-slate-500">
                            Заказов пока нет.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
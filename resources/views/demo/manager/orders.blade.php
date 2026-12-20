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
            <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-5 py-4">Заказ</th>
                    <th class="px-5 py-4">Клиент</th>
                    <th class="px-5 py-4">Обработка</th>
                    <th class="px-5 py-4">Оплата</th>
                    <th class="px-5 py-4">Позиции</th>
                    <th class="px-5 py-4 text-right">Сумма</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-slate-100">
                @forelse ($orders as $order)
                    <tr class="hover:bg-slate-50">
                        <td class="whitespace-nowrap px-5 py-4 font-semibold">
                            №{{ $order->number }}
                        </td>

                        <td class="px-5 py-4">
                            {{ $order->demoClient->name }}
                        </td>

                        <td class="px-5 py-4">
                            {{ $order->processing_status }}
                        </td>

                        <td class="px-5 py-4">
                            {{ $order->payment_status }}
                        </td>

                        <td class="whitespace-nowrap px-5 py-4">
                            {{ $order->matched_count }} / {{ $order->items_count }}

                            @if ($order->pending_count > 0)
                                <span class="ml-1 text-amber-600">
                                    (+{{ $order->pending_count }})
                                </span>
                            @endif
                        </td>

                        <td class="whitespace-nowrap px-5 py-4 text-right font-semibold">
                            {{ number_format($order->total_kopecks / 100, 2, ',', ' ') }} ₽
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

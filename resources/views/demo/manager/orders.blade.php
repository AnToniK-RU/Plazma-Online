@extends('layouts.app')

@section('title', 'Заказы — Plazma')

@section('content')
@php
    $select = 'mt-1 block rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-blue-600 focus:outline-none focus:ring-1 focus:ring-blue-600';
    $filtered = $filterProcessing !== null || $filterPayment !== null;
@endphp

<div class="mb-8">
    <div class="text-sm text-slate-500">Рабочее пространство</div>
    <h1 class="mt-1 text-3xl font-bold">Заказы</h1>
    <p class="mt-2 text-slate-600">Все заказы клиентов</p>
</div>

<form method="GET" action="{{ route('demo.manager.orders') }}"
      class="mb-4 flex flex-wrap items-end gap-4">
    <label class="block">
        <span class="text-xs text-slate-600">Обработка</span>
        <select name="processing" class="{{ $select }}">
            <option value="">Все</option>
            @foreach (config('plazma.processing_statuses') as $code => $status)
                <option value="{{ $code }}" @selected($filterProcessing === $code)>{{ $status['label'] }}</option>
            @endforeach
        </select>
    </label>

    <label class="block">
        <span class="text-xs text-slate-600">Оплата</span>
        <select name="payment" class="{{ $select }}">
            <option value="">Все</option>
            @foreach (config('plazma.payment_statuses') as $code => $status)
                <option value="{{ $code }}" @selected($filterPayment === $code)>{{ $status['label'] }}</option>
            @endforeach
        </select>
    </label>

    <div class="flex items-center gap-3">
        <button type="submit"
                class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-medium text-white hover:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
            Показать
        </button>

        @if ($filtered)
            <a href="{{ route('demo.manager.orders') }}" class="text-sm text-slate-600 hover:text-blue-700">
                Сбросить
            </a>
        @endif
    </div>
</form>

<p class="mb-3 text-sm text-slate-500">Показано: {{ $orders->count() }} из {{ $totalOrders }}</p>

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
                            {{ $filtered ? 'Нет заказов с выбранными статусами.' : 'Заказов пока нет.' }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
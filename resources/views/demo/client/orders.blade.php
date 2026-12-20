@extends('layouts.app')

@section('title', 'Мои заказы — Plazma')

@section('content')
<div class="mb-8">
    <div class="text-sm text-slate-500">Личный кабинет покупателя</div>
    <h1 class="mt-1 text-3xl font-bold">Мои заказы</h1>
    <p class="mt-2 text-slate-600">{{ $client->name }}</p>
</div>

<div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
    @forelse ($orders as $order)
        <a href="{{ route('demo.client.order', [$client, $order->number]) }}"
           class="block border-b border-slate-200 p-5 last:border-b-0 hover:bg-slate-50 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-blue-700">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <div class="text-lg font-semibold">Заказ №{{ $order->number }}</div>
                    <div class="mt-1 text-sm text-slate-500">
                        {{ $order->created_at->format('d.m.Y H:i') }}
                    </div>
                </div>

                <div class="text-right">
                    @if ($order->matched_count > 0)
                        <div class="text-lg font-bold">
                            {{ \App\Support\Money::format($order->total_kopecks) }}
                        </div>
                        <div class="mt-1 text-sm text-slate-500">
                            {{ $order->pending_count > 0 ? 'Предварительная сумма' : 'Сумма заказа' }}
                        </div>
                    @else
                        <div class="text-sm text-slate-500">Сумма появится после подбора</div>
                    @endif
                </div>
            </div>

            <div class="mt-4 flex flex-wrap items-center gap-x-6 gap-y-2 text-sm">
                <x-status-badge type="processing" :status="$order->processing_status" />
                <x-status-badge type="payment" :status="$order->payment_status" />
                <span class="text-slate-500">
                    Подобрано <span class="font-medium text-slate-900">{{ $order->matched_count }} из {{ $order->items_count }}</span>
                </span>
            </div>

            @if ($order->pending_count > 0)
                <div class="mt-4 rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-800">
                    Ожидают подбора: {{ $order->pending_count }} поз.
                    Итоговая сумма может измениться.
                </div>
            @endif
        </a>
    @empty
        <div class="p-10 text-center text-slate-500">
            Заказов пока нет.
        </div>
    @endforelse
</div>
@endsection
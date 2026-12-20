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
        <div class="border-b border-slate-200 p-5 last:border-b-0">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <div class="text-lg font-semibold">
                        Заказ №{{ $order->number }}
                    </div>

                    <div class="mt-1 text-sm text-slate-500">
                        {{ $order->created_at->format('d.m.Y H:i') }}
                    </div>
                </div>

                <div class="text-right">
                    <div class="text-lg font-bold">
                        {{ number_format($order->total_kopecks / 100, 2, ',', ' ') }} ₽
                    </div>
                    <div class="mt-1 text-sm text-slate-500">
                        Предварительная сумма
                    </div>
                </div>
            </div>

            <div class="mt-5 flex flex-wrap items-center gap-x-8 gap-y-3 text-sm">
                <div>
                    <span class="text-slate-500">Обработка:</span>
                    <span class="ml-1 font-medium">{{ $order->processing_status }}</span>
                </div>

                <div>
                    <span class="text-slate-500">Оплата:</span>
                    <span class="ml-1 font-medium">{{ $order->payment_status }}</span>
                </div>

                <div>
                    <span class="text-slate-500">Позиции:</span>
                    <span class="ml-1 font-medium">{{ $order->matched_count }} из {{ $order->items_count }}</span>
                </div>
            </div>

            @if ($order->pending_count > 0)
                <div class="mt-4 rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-800">
                    Ожидают подбора: {{ $order->pending_count }} поз.
                    Итоговая сумма может измениться.
                </div>
            @endif
        </div>
    @empty
        <div class="p-10 text-center text-slate-500">
            Заказов пока нет.
        </div>
    @endforelse
</div>
@endsection

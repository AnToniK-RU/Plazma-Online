@extends('layouts.app')

@section('title', 'Заказ №' . $order->number . ' — Менеджер — Plazma')

@section('content')
@php
    $actions = config('plazma.manager_actions');
    $primary = 'rounded-lg bg-blue-700 px-4 py-2 text-sm font-medium text-white hover:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700';
    $danger = 'rounded-lg border border-red-300 bg-white px-4 py-2 text-sm font-medium text-red-700 hover:bg-red-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-600';
@endphp

<div class="mb-6">
    <a href="{{ route('demo.manager.orders') }}" class="text-sm text-slate-500 hover:text-blue-700">
        Все заказы
    </a>

    <div class="mt-3 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold tracking-tight">Заказ №{{ $order->number }}</h1>
            <p class="mt-1 text-sm text-slate-500">
                {{ $order->demoClient->name }}, создан {{ $order->created_at->format('d.m.Y H:i') }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <x-status-badge type="processing" :status="$order->processing_status" />
            <x-status-badge type="payment" :status="$order->payment_status" />
        </div>
    </div>
</div>

@if (session('status'))
    <div role="status" class="mb-6 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
        {{ session('status') }}
    </div>
@endif

<div class="grid gap-6 md:grid-cols-2">
    {{-- Статус обработки --}}
    <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="text-lg font-semibold">Статус обработки</h2>
        <p class="mt-1 text-sm text-slate-600">
            {{ config("plazma.processing_statuses.{$order->processing_status}.description") }}
        </p>

        @error('processing_status')
            <p class="mt-4 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{{ $message }}</p>
        @enderror

        @if (count($processingNext) > 0)
            <form method="POST" action="{{ route('demo.manager.order.processing', $order->number) }}" class="mt-5 flex flex-wrap gap-3">
                @csrf
                @foreach ($processingNext as $next)
                    <button type="submit" name="processing_status" value="{{ $next }}"
                            @if ($next === 'cancelled') onclick="return confirm('Отменить заказ? Это действие нельзя отменить.')" @endif
                            class="{{ $next === 'cancelled' ? $danger : $primary }}">
                        {{ $actions[$next] ?? $next }}
                    </button>
                @endforeach
            </form>
        @else
            <p class="mt-5 text-sm text-slate-500">Статус окончательный, переходов нет.</p>
        @endif
    </section>

    {{-- Оплата --}}
    <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="text-lg font-semibold">Оплата</h2>
        <p class="mt-1 text-sm text-slate-600">
            Статус оплаты не зависит от статуса обработки заказа.
        </p>

        @error('payment_status')
            <p class="mt-4 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{{ $message }}</p>
        @enderror

        @if (count($paymentNext) > 0)
            <form method="POST" action="{{ route('demo.manager.order.payment', $order->number) }}" class="mt-5 flex flex-wrap gap-3">
                @csrf
                @foreach ($paymentNext as $next)
                    <button type="submit" name="payment_status" value="{{ $next }}" class="{{ $primary }}">
                        {{ $actions[$next] ?? $next }}
                    </button>
                @endforeach
            </form>
        @else
            <p class="mt-5 text-sm text-slate-500">Оплата получена.</p>
        @endif
    </section>
</div>

{{-- Состав --}}
<section class="mt-6 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <h2 class="text-lg font-semibold">Состав заказа</h2>

        <a href="{{ route('demo.client.order', [$order->demo_client_id, $order->number]) }}"
           target="_blank" rel="noopener"
           class="text-sm font-medium text-blue-700 hover:underline">
            Открыть как клиент
        </a>
    </div>

    <dl class="mt-4 grid grid-cols-3 gap-4 text-sm">
        <div>
            <dt class="text-slate-500">Позиций</dt>
            <dd class="mt-0.5 text-xl font-semibold">{{ $itemsCount }}</dd>
        </div>
        <div>
            <dt class="text-slate-500">Подобрано</dt>
            <dd class="mt-0.5 text-xl font-semibold">{{ $matchedCount }}</dd>
        </div>
        <div>
            <dt class="text-slate-500">Ожидают подбора</dt>
            <dd class="mt-0.5 text-xl font-semibold {{ $pendingCount > 0 ? 'text-amber-700' : '' }}">{{ $pendingCount }}</dd>
        </div>
    </dl>

    <div class="mt-5 flex flex-wrap items-baseline justify-between gap-2 border-t border-slate-100 pt-4">
        <div class="text-sm text-slate-600">Сумма подобранных позиций</div>
        <div class="text-2xl font-bold">
            {{ $matchedCount > 0 ? \App\Support\Money::format($totalKopecks) : '—' }}
        </div>
    </div>
</section>

{{-- История --}}
<section class="mt-6 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
    <h2 class="text-lg font-semibold">История заказа</h2>

    <div class="mt-5">
        <x-order-history :events="$events" />
    </div>
</section>
@endsection
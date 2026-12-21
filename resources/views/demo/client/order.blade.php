@extends('layouts.app')

@section('title', 'Заказ №' . $order->number . ' — Plazma')

@section('content')
@php
    $statuses = config('plazma.processing_statuses');
    $steps = config('plazma.tracker');
    $current = $order->processing_status;
    $info = $statuses[$current] ?? ['label' => $current, 'description' => ''];
    $currentIndex = array_search($current, $steps, true);
    $needsAction = $current === 'offer_ready' && $order->payment_status === 'unpaid';

    $itemsTotal = $order->items->count();
    $percent = $itemsTotal > 0 ? intdiv($matchedCount * 100, $itemsTotal) : 0;
    $preliminary = $order->invoiceIsPreliminary($pendingCount);

    // Цвета иконки статуса. Классы записаны целиком, чтобы их увидел Tailwind.
    $tones = [
        'slate' => 'bg-slate-100 text-slate-600',
        'blue' => 'bg-blue-50 text-blue-700',
        'amber' => 'bg-amber-50 text-amber-700',
        'green' => 'bg-emerald-50 text-emerald-700',
        'red' => 'bg-red-50 text-red-700',
    ];
    $tone = $tones[$info['tone'] ?? 'slate'] ?? $tones['slate'];

    // Контуры иконок (Heroicons, outline).
    $icons = [
        'received' => 'M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z',
        'processing' => 'M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
        'offer_ready' => 'M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3',
        'completed' => 'M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
        'cancelled' => 'm9.75 9.75 4.5 4.5m0-4.5-4.5 4.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
    ];
    $downloadIcon = $icons['offer_ready'];

    $requisites = array_filter([
        'Плательщик' => $order->payer_name,
        'ИНН' => $order->payer_inn,
        'КПП' => $order->payer_kpp,
        'Адрес' => $order->payer_address,
        'Эл. почта' => $order->payer_email,
    ]);
@endphp

{{-- Заголовок --}}
<div class="mb-6">
    <a href="{{ route('demo.client.orders', $client) }}" class="text-sm text-slate-500 hover:text-blue-700">
        Все заказы
    </a>

    <h1 class="mt-3 text-3xl font-bold tracking-tight">Заказ №{{ $order->number }}</h1>
    <p class="mt-1 text-sm text-slate-500">
        Создан {{ $order->created_at->format('d.m.Y H:i') }}
    </p>
</div>

<div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem] lg:items-start">
    {{-- Состояние обработки --}}
    <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="sr-only">Состояние обработки</h2>

        @if ($current !== 'cancelled')
            <ol class="grid grid-cols-4 gap-2 sm:gap-3">
                @foreach ($steps as $i => $step)
                    @php
                        $done = $currentIndex !== false && $i < $currentIndex;
                        $active = $currentIndex !== false && $i === $currentIndex;
                    @endphp
                    <li @if ($active) aria-current="step" @endif>
                        <div class="h-1.5 rounded-full {{ $done || $active ? 'bg-blue-600' : 'bg-slate-200' }}"></div>
                        <div class="sr-only mt-2 items-center gap-1.5 text-sm sm:not-sr-only sm:flex {{ $active ? 'font-semibold text-slate-900' : ($done ? 'text-slate-700' : 'text-slate-400') }}">
                            @if ($done)
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="size-4 shrink-0 text-blue-600" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
                            @endif
                            {{ $statuses[$step]['label'] }}
                        </div>
                    </li>
                @endforeach
            </ol>

            @if ($currentIndex !== false)
                <p class="mt-3 text-xs text-slate-500 sm:hidden">Этап {{ $currentIndex + 1 }} из {{ count($steps) }}</p>
            @endif
        @endif

        <div class="{{ $current !== 'cancelled' ? 'mt-6' : '' }} flex items-start gap-4">
            <span class="flex size-12 shrink-0 items-center justify-center rounded-xl {{ $tone }}">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icons[$current] ?? $icons['received'] }}" /></svg>
            </span>

            <div class="min-w-0">
                <div class="text-2xl font-semibold leading-tight">{{ $info['label'] }}</div>
                <p class="mt-1 max-w-2xl leading-relaxed text-slate-600">{{ $info['description'] }}</p>
            </div>
        </div>

        @if ($needsAction)
            <div class="mt-5 rounded-lg border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-900">
                <span class="font-semibold">Требуется ваше действие.</span>
                {{ $info['action'] }}
            </div>
        @endif

        @if (! empty($info['next']))
            <div class="mt-5 flex items-start gap-2 text-sm text-slate-600">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="mt-0.5 size-4 shrink-0 text-slate-400" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" /></svg>
                <p><span class="font-medium text-slate-800">Что дальше.</span> {{ $info['next'] }}</p>
            </div>
        @endif

        @if ($order->processing_note)
            <div class="mt-5 max-w-2xl border-l-2 border-slate-300 pl-4 text-sm leading-relaxed text-slate-600">
                <div class="text-xs text-slate-500">Примечание к заказу</div>
                <div class="whitespace-pre-line">{{ $order->processing_note }}</div>
            </div>
        @endif

        {{-- Автообновление: второстепенная функция, поэтому внизу карточки мелким шрифтом --}}
        <div class="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4 text-xs text-slate-500"
             x-data="orderPoller(@js([
                 'url' => route('demo.client.order.state', [$client, $order->number], false),
                 'version' => $order->version,
             ]))">
            <span x-text="statusText">Страница обновляется автоматически.</span>

            <button type="button" @click="refresh()" :disabled="checking"
                    class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 font-medium text-slate-700 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700 disabled:opacity-50">
                Обновить сейчас
            </button>
        </div>
    </section>

    {{-- Сводка: сумма, подбор, счёт --}}
    <aside class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="text-sm font-medium text-slate-500">{{ $preliminary && $matchedCount > 0 ? 'Предварительная сумма' : 'Сумма заказа' }}</h2>

        @if ($matchedCount > 0)
            <div class="mt-1 text-3xl font-bold tracking-tight">{{ \App\Support\Money::format($totalKopecks) }}</div>
        @else
            <div class="mt-1 text-lg text-slate-500">Появится после подбора</div>
        @endif

        <div class="mt-5">
            <div class="flex items-baseline justify-between text-sm">
                <span class="text-slate-500">Подобрано позиций</span>
                <span class="font-medium">{{ $matchedCount }} из {{ $itemsTotal }}</span>
            </div>
            <div class="mt-2 h-2 overflow-hidden rounded-full bg-slate-100" role="progressbar"
                 aria-label="Подобрано позиций" aria-valuemin="0" aria-valuemax="{{ $itemsTotal }}" aria-valuenow="{{ $matchedCount }}">
                <div class="h-full rounded-full bg-blue-600" style="width: {{ $percent }}%"></div>
            </div>
        </div>

        @if ($pendingCount > 0)
            <p class="mt-4 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-800">
                Не подобрано позиций: {{ $pendingCount }}. В сумму они не входят, итог может измениться.
            </p>
        @elseif ($matchedCount > 0 && $preliminary)
            <p class="mt-4 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-800">
                Подбор ещё идёт: цены и состав могут измениться.
            </p>
        @endif

        <div class="mt-5 flex items-center justify-between gap-3 border-t border-slate-100 pt-4 text-sm">
            <span class="text-slate-500">Оплата</span>
            <x-status-badge type="payment" :status="$order->payment_status" />
        </div>

        <div class="mt-4">
            @if ($order->invoiceAvailable($matchedCount))
                <a href="{{ route('demo.client.order.invoice', [$client, $order->number]) }}"
                   class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-medium text-white hover:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $downloadIcon }}" /></svg>
                    Скачать счёт (PDF)
                </a>

                @if ($preliminary)
                    <p class="mt-2 text-sm text-amber-800">
                        Счёт предварительный: подбор ещё не завершён, итоговая сумма может измениться.
                    </p>
                @endif
            @elseif ($current === 'cancelled')
                <p class="text-sm text-slate-500">Заказ отменён, счёт недоступен.</p>
            @else
                <p class="text-sm text-slate-500">Счёт станет доступен, когда менеджер подберёт хотя бы одну позицию.</p>
            @endif
        </div>
    </aside>
</div>

{{-- Позиции --}}
<section class="mt-6 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
    <div class="border-b border-slate-200 px-5 py-4">
        <h2 class="text-lg font-semibold">Товары и предложение</h2>
    </div>

    <div class="hidden gap-x-6 border-b border-slate-200 bg-slate-50 px-5 py-3 text-xs text-slate-500 lg:grid lg:grid-cols-[minmax(0,4fr)_minmax(0,4fr)_4.5rem_6.5rem_7rem_9rem]">
        <div>Вы заказали</div>
        <div>Предложение поставщика</div>
        <div class="text-right">Кол-во</div>
        <div class="text-right">Цена</div>
        <div class="text-right">Сумма</div>
        <div>Отгрузка</div>
    </div>

    <div class="divide-y divide-slate-100">
        @foreach ($order->items as $item)
            @php $matched = $item->matching_status === 'matched'; @endphp

            <div class="grid grid-cols-2 gap-x-4 gap-y-3 px-5 py-4 lg:grid-cols-[minmax(0,4fr)_minmax(0,4fr)_4.5rem_6.5rem_7rem_9rem] lg:items-start lg:gap-x-6">
                <div class="col-span-2 min-w-0 lg:col-span-1">
                    <div class="text-xs text-slate-500 lg:hidden">Вы заказали</div>
                    <div class="break-words font-medium">{{ $item->client_name }}</div>
                </div>

                <div class="col-span-2 min-w-0 lg:col-span-1">
                    <div class="text-xs text-slate-500 lg:hidden">Предложение поставщика</div>
                    @if ($matched)
                        <div class="break-words">{{ $item->supplier_name }}</div>
                        @if ($item->supplier_sku)
                            <div class="mt-0.5 break-words text-xs text-slate-500">Артикул {{ $item->supplier_sku }}</div>
                        @endif
                    @else
                        <div class="text-slate-500">Предложения пока нет</div>
                    @endif
                </div>

                <div class="lg:text-right">
                    <div class="text-xs text-slate-500 lg:hidden">Количество</div>
                    <div>{{ $item->quantity }} {{ $item->unit }}</div>
                </div>

                <div class="lg:text-right">
                    <div class="text-xs text-slate-500 lg:hidden">Цена</div>
                    @if ($matched && $item->unit_price_kopecks !== null)
                        <div>{{ \App\Support\Money::format($item->unit_price_kopecks) }}</div>
                    @elseif (! $matched)
                        <x-status-badge type="matching" status="pending" />
                    @else
                        <div class="text-slate-500">Уточняется</div>
                    @endif
                </div>

                <div class="lg:text-right">
                    <div class="text-xs text-slate-500 lg:hidden">Сумма</div>
                    <div class="font-semibold">
                        {{ \App\Support\Money::format($item->lineTotalKopecks()) }}
                    </div>
                </div>

                <div>
                    <div class="text-xs text-slate-500 lg:hidden">Отгрузка</div>
                    <div class="{{ $matched && $item->shipping_eta ? '' : 'text-slate-400' }}">
                        {{ $matched && $item->shipping_eta ? $item->shipping_eta : '—' }}
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="border-t border-slate-200 bg-slate-50 px-5 py-4">
        <div class="flex flex-wrap items-baseline justify-between gap-2">
            <div class="text-sm text-slate-600">
                Итого по подобранным позициям ({{ $matchedCount }} из {{ $order->items->count() }})
            </div>

            @if ($matchedCount > 0)
                <div class="text-2xl font-bold">{{ \App\Support\Money::format($totalKopecks) }}</div>
            @else
                <div class="text-slate-500">Сумма появится после подбора</div>
            @endif
        </div>

        @if ($pendingCount > 0)
            <p class="mt-2 text-sm text-amber-800">
                Ещё {{ $pendingCount }} поз. ожидают подбора и в сумму не входят.
                Когда менеджер подберёт товар, итог изменится.
            </p>
        @endif
    </div>
</section>

{{-- Оплата и реквизиты --}}
<div class="mt-6 grid gap-6 md:grid-cols-2">
    <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="text-lg font-semibold">Оплата и счёт</h2>

        <div class="mt-4 flex items-center gap-3 text-sm">
            <span class="text-slate-500">Оплата</span>
            <x-status-badge type="payment" :status="$order->payment_status" />
        </div>

        @if ($order->invoice_number)
            <dl class="mt-4 text-sm">
                <dt class="text-slate-500">Номер счёта</dt>
                <dd class="mt-0.5 font-medium">{{ $order->invoice_number }}</dd>
            </dl>
        @endif

        @if ($order->invoice_note)
            <p class="mt-4 text-sm leading-relaxed text-slate-500">{{ $order->invoice_note }}</p>
        @endif
    </section>

    <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="text-lg font-semibold">Реквизиты плательщика</h2>

        <dl class="mt-4 space-y-3 text-sm">
            @foreach ($requisites as $label => $value)
                <div>
                    <dt class="text-slate-500">{{ $label }}</dt>
                    <dd class="mt-0.5 break-words font-medium">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>

        @if ($order->payer_note)
            <p class="mt-4 text-sm leading-relaxed text-slate-500">{{ $order->payer_note }}</p>
        @endif
    </section>
</div>

{{-- История --}}
<section class="mt-6 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
    <h2 class="text-lg font-semibold">История заказа</h2>

    <div class="mt-5">
        <x-order-history :events="$events" />
    </div>
</section>
@endsection
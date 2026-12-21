@extends('layouts.app')

@section('title', 'Заказ №' . $order->number . ' — Менеджер — Plazma')

@section('content')
@php
    $actions = config('plazma.manager_actions');
    $primary = 'rounded-lg bg-blue-700 px-4 py-2 text-sm font-medium text-white hover:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700';
    $danger = 'rounded-lg border border-red-300 bg-white px-4 py-2 text-sm font-medium text-red-700 hover:bg-red-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-600';
    $blocked = 'cursor-not-allowed rounded-lg bg-slate-200 px-4 py-2 text-sm font-medium text-slate-500';
    $input = 'mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-blue-600 focus:outline-none focus:ring-1 focus:ring-blue-600 disabled:bg-slate-50 disabled:text-slate-500';
    $editable = $order->processing_status === 'processing';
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
                    @php
                        $label = $actions[$order->processing_status . '>' . $next] ?? $actions[$next] ?? $next;
                        $blocker = $processingBlockers[$next] ?? null;
                    @endphp

                    @if ($blocker)
                        <button type="button" disabled title="{{ $blocker }}" class="{{ $blocked }}">{{ $label }}</button>
                    @else
                        <button type="submit" name="processing_status" value="{{ $next }}"
                                @if ($next === 'cancelled') onclick="return confirm('Отменить заказ? Это действие нельзя отменить.')" @endif
                                class="{{ $next === 'cancelled' ? $danger : $primary }}">
                            {{ $label }}
                        </button>
                    @endif
                @endforeach
            </form>

            @foreach (array_filter($processingBlockers) as $blocker)
                <p class="mt-3 text-sm text-amber-800">{{ $blocker }}</p>
            @endforeach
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

{{-- Комментарий для клиента --}}
<section class="mt-6 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
    <h2 class="text-lg font-semibold">Комментарий для клиента</h2>
    <p class="mt-1 text-sm text-slate-600">
        Клиент увидит его на странице заказа как «Примечание к заказу». Пустой текст удалит комментарий.
    </p>

    @error('processing_note')
        <p role="alert" class="mt-4 rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-sm font-medium text-red-800">{{ $message }}</p>
    @enderror

    <form method="POST" action="{{ route('demo.manager.order.note', $order->number) }}" class="mt-4">
        @csrf
        <label for="processing_note" class="sr-only">Комментарий для клиента</label>
        <textarea id="processing_note" name="processing_note" rows="4" maxlength="1000" class="{{ $input }}">{{ old('processing_note', $order->processing_note) }}</textarea>

        <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
            <span class="text-xs text-slate-500">До 1000 символов</span>
            <button type="submit" class="{{ $primary }}">Сохранить комментарий</button>
        </div>
    </form>
</section>

{{-- Состав и подбор --}}
<section class="mt-6 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <h2 class="text-lg font-semibold">Состав заказа и подбор</h2>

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

    @error('items')
        <p class="mt-4 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{{ $message }}</p>
    @enderror

    @unless ($editable)
        <p class="mt-4 text-sm text-slate-500">
            Позиции можно менять, пока заказ в статусе «Подбираем товары».
            @if ($order->processing_status === 'received')
                Сначала возьмите заказ в работу.
            @elseif ($order->processing_status === 'offer_ready')
                Чтобы изменить предложение, верните заказ в работу.
            @endif
        </p>
    @endunless

    <div class="mt-5 divide-y divide-slate-100 border-t border-slate-100">
        @foreach ($order->items as $item)
            @php
                $bag = 'item' . $item->id;
                $failed = $errors->hasBag($bag);
                $bagErrors = $failed ? $errors->getBag($bag) : null;
                // После ошибки показываем то, что ввёл менеджер, только в «упавшей» форме.
                $val = fn (string $field, $fallback) => $failed ? old($field, $fallback) : $fallback;
            @endphp

            <form id="item-{{ $item->id }}" method="POST"
                  action="{{ route('demo.manager.order.item', [$order->number, $item->id]) }}"
                  class="scroll-mt-6 py-5">
                @csrf

                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="text-xs text-slate-500">Позиция {{ $loop->iteration }}, заказал клиент</div>
                        <div class="break-words font-medium">{{ $item->client_name }}</div>
                    </div>
                    <x-status-badge type="matching" :status="$item->matching_status" />
                </div>

                <div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-6">
                    <label class="block sm:col-span-2">
                        <span class="text-xs text-slate-600">Товар поставщика</span>
                        <input type="text" name="supplier_name" maxlength="255"
                               value="{{ $val('supplier_name', $item->supplier_name) }}"
                               @disabled(! $editable) class="{{ $input }}">
                    </label>

                    <label class="block">
                        <span class="text-xs text-slate-600">Артикул</span>
                        <input type="text" name="supplier_sku" maxlength="100"
                               value="{{ $val('supplier_sku', $item->supplier_sku) }}"
                               @disabled(! $editable) class="{{ $input }}">
                    </label>

                    <label class="block">
                        <span class="text-xs text-slate-600">Количество, {{ $item->unit }}</span>
                        <input type="number" name="quantity" min="1" max="100000"
                               value="{{ $val('quantity', $item->quantity) }}"
                               @disabled(! $editable) class="{{ $input }}">
                    </label>

                    <label class="block">
                        <span class="text-xs text-slate-600">Цена за ед., ₽</span>
                        <input type="text" name="unit_price" inputmode="decimal" placeholder="0,00"
                               value="{{ $val('unit_price', \App\Support\Money::toInput($item->unit_price_kopecks)) }}"
                               @disabled(! $editable) class="{{ $input }}">
                    </label>

                    <label class="block">
                        <span class="text-xs text-slate-600">Срок отгрузки</span>
                        <input type="text" name="shipping_eta" maxlength="255"
                               value="{{ $val('shipping_eta', $item->shipping_eta) }}"
                               @disabled(! $editable) class="{{ $input }}">
                    </label>
                </div>

                @if ($bagErrors)
                    <div role="alert" class="mt-3 rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-sm font-medium text-red-800">
                        <ul class="space-y-1">
                            @foreach ($bagErrors->all() as $message)
                                <li>{{ $message }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
                    <div class="text-sm text-slate-600">
                        Сумма по позиции:
                        <span class="font-semibold text-slate-900">
                            {{ \App\Support\Money::format($item->lineTotalKopecks()) }}
                        </span>
                    </div>

                    <div class="flex items-center gap-3">
                        @if (session('saved_item') === $item->id)
                            <span role="status" class="text-sm text-emerald-700">Сохранено</span>
                        @endif

                        @if ($editable)
                            <button type="submit" class="{{ $primary }}">Сохранить позицию</button>
                        @endif
                    </div>
                </div>
            </form>
        @endforeach
    </div>
</section>

{{-- История --}}
<section class="mt-6 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
    <h2 class="text-lg font-semibold">История заказа</h2>

    <div class="mt-5">
        <x-order-history :events="$events" />
    </div>
</section>

<script>
    document.querySelector('[role="alert"]')?.scrollIntoView({ block: 'center' });
</script>

@endsection
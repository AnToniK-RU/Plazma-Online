@php
    $cfg = config('plazma.invoice');

    // Рубли и копейки из целых копеек, без float и без знака ₽ (как в образце).
    $money = fn (int $kopecks): string => number_format(intdiv($kopecks, 100), 0, ',', "\u{00A0}")
        . ',' . str_pad((string) ($kopecks % 100), 2, '0', STR_PAD_LEFT);

    // Номер позиции в счёте совпадает с номером позиции в заявке.
    $positions = $order->items->values()->map(fn ($item, $i) => ['n' => $i + 1, 'item' => $item]);
    $billed = $positions->filter(fn ($p) => $p['item']->lineTotalKopecks() !== null);
    $pending = $positions->filter(fn ($p) => $p['item']->lineTotalKopecks() === null);
    $preliminary = $order->invoiceIsPreliminary($pending->count());

    $payerCodes = collect(['ИНН' => $order->payer_inn, 'КПП' => $order->payer_kpp])
        ->filter()
        ->map(fn ($value, $label) => $label . ' ' . $value)
        ->implode(' / ');
@endphp
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <title>Счёт {{ $order->invoice_number }}</title>
    <style>
        @page { margin: 16mm 14mm; }
        body, table, th, td, div, p { font-family: 'DejaVu Sans', sans-serif; }
        body { font-size: 9pt; line-height: 1.45; color: #0f172a; }
        h1 { margin: 6pt 0 2pt; font-size: 18pt; }
        .top { font-size: 8pt; color: #64748b; }
        .sub { font-size: 11pt; color: #334155; }
        .meta { margin-top: 3pt; font-size: 8pt; color: #64748b; }
        .banner { margin-top: 10pt; padding: 6pt 9pt; border: 1px solid #fca5a5; background: #fef2f2; color: #991b1b; font-weight: bold; }
        .banner-prelim { border-color: #fcd34d; background: #fffbeb; color: #92400e; }
        .parties { width: 100%; margin-top: 12pt; border-collapse: collapse; }
        .party { width: 50%; padding: 7pt 9pt; border: 1px solid #cbd5e1; vertical-align: top; }
        .label { margin-bottom: 3pt; font-size: 7.5pt; color: #64748b; }
        .muted { color: #64748b; }
        .items { width: 100%; margin-top: 12pt; border-collapse: collapse; table-layout: fixed; }
        .items thead { display: table-header-group; }
        .items tr { page-break-inside: avoid; }
        .items th { padding: 5pt; border: 1px solid #cbd5e1; background: #f1f5f9; font-size: 8pt; text-align: left; }
        .items td { padding: 5pt; border: 1px solid #cbd5e1; vertical-align: top; word-wrap: break-word; }
        .num { text-align: right; white-space: nowrap; }
        .small { font-size: 7.5pt; color: #64748b; }
        .totals { width: 100%; margin-top: 8pt; border-collapse: collapse; }
        .totals td { padding: 4pt 5pt; font-size: 11pt; font-weight: bold; }
        .notes { margin-top: 8pt; font-size: 8pt; color: #334155; }
        .notes p { margin: 0 0 3pt; }
    </style>
</head>
<body>
    <div class="top">{{ $cfg['header'] }}</div>
    <h1>УЧЕБНЫЙ СЧЁТ</h1>
    <div class="sub">{{ $order->invoice_number }} / Заявка №{{ $order->number }}</div>
    <div class="meta">
        Заявка от {{ $order->created_at->format('d.m.Y') }}.
        Документ сформирован {{ $generatedAt->format('d.m.Y') }}.
    </div>

    <div class="banner">
        {{ $cfg['warning'] }} {{ $cfg['not_for_payment'] }}
    </div>

    @if ($preliminary)
        <div class="banner banner-prelim">
            Предварительный счёт. Подбор товаров ещё не завершён: итоговая сумма может измениться.
        </div>
    @endif

    <table class="parties">
        <tr>
            <td class="party">
                <div class="label">Поставщик</div>
                <strong>{{ $cfg['seller_name'] }}</strong>
                <div class="muted">({{ $cfg['seller_note'] }})</div>
            </td>
            <td class="party">
                <div class="label">Плательщик</div>
                <strong>{{ $order->payer_name }}</strong>
                @if ($payerCodes !== '')
                    <div>{{ $payerCodes }}</div>
                @endif
                @if ($order->payer_address)
                    <div>{{ $order->payer_address }}</div>
                @endif
                @if ($order->payer_email)
                    <div>{{ $order->payer_email }}</div>
                @endif
            </td>
        </tr>
    </table>

    <div class="notes"><p>{{ $cfg['bank_note'] }}</p></div>

    <table class="items">
        <thead>
            <tr>
                <th style="width: 6%;">№</th>
                <th style="width: 46%;">Товар поставщика</th>
                <th class="num" style="width: 12%;">Кол-во</th>
                <th class="num" style="width: 18%;">Цена, руб.</th>
                <th class="num" style="width: 18%;">Сумма, руб.</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($billed as $row)
                @php $item = $row['item']; @endphp
                <tr>
                    <td>{{ $row['n'] }}</td>
                    <td>
                        {{ $item->supplier_name }}
                        @if ($item->supplier_sku)
                            <div class="small">Артикул {{ $item->supplier_sku }}</div>
                        @endif
                        @if ($item->shipping_eta)
                            <div class="small">Отгрузка: {{ $item->shipping_eta }}</div>
                        @endif
                    </td>
                    <td class="num">{{ $item->quantity }} {{ $item->unit }}</td>
                    <td class="num">{{ $money($item->unit_price_kopecks) }}</td>
                    <td class="num">{{ $money($item->lineTotalKopecks()) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr>
            <td>{{ $preliminary ? 'Итого по подобранным позициям (предварительно):' : 'Итого к оплате:' }}</td>
            <td class="num">{{ $money($totalKopecks) }} руб.</td>
        </tr>
    </table>

    <div class="notes">
        <p>{{ $cfg['vat_note'] }}</p>

        @foreach ($pending as $row)
            <p>
                Позиция {{ $row['n'] }}: {{ $row['item']->client_name }},
                {{ $row['item']->quantity }} {{ $row['item']->unit }} — ожидает подбора, в счёт и итог не включена.
            </p>
        @endforeach

        <p>В счёт включено подобранных позиций: {{ $billed->count() }} из {{ $positions->count() }}.</p>
        <p>Статус оплаты: {{ config("plazma.payment_statuses.{$order->payment_status}.label", $order->payment_status) }}.</p>
    </div>
</body>
</html>
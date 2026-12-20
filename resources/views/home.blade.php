@extends('layouts.app')

@section('title', 'Plazma — кабинет покупателя')

@section('content')
@php
    $clients = [
        ['id' => 1, 'title' => 'Клиент 1', 'text' => 'Видит заказ №853933'],
        ['id' => 2, 'title' => 'Клиент 2', 'text' => 'Видит заказы №853934 и №853935'],
    ];
@endphp

<div class="mx-auto max-w-3xl py-6 sm:py-14">
    <h1 class="text-4xl font-semibold leading-tight tracking-tight sm:text-5xl">
        Заявка, подбор и счёт — в одном кабинете
    </h1>

    <p class="mt-6 max-w-xl text-lg leading-relaxed text-slate-600">
        Учебный прототип для торговой компании. Покупатель следит за обработкой
        заявки и скачивает счёт, а менеджер подбирает товары поставщиков
        и меняет статусы.
    </p>

    <p class="mt-3 max-w-xl leading-relaxed text-slate-600">
        Откройте менеджера и клиента в соседних вкладках: изменения менеджера
        появятся в кабинете покупателя.
    </p>

    <div class="mt-12 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        @foreach ($clients as $client)
            <a href="{{ route('demo.client.orders', $client['id']) }}"
               class="flex items-center justify-between gap-6 border-b border-slate-200 px-6 py-5 hover:bg-slate-50 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-blue-700">
                <span>
                    <span class="block text-lg font-semibold">{{ $client['title'] }}</span>
                    <span class="mt-0.5 block text-sm text-slate-500">{{ $client['text'] }}</span>
                </span>
                <span class="shrink-0 text-sm font-medium text-blue-700">Открыть кабинет</span>
            </a>
        @endforeach

        <a href="{{ route('demo.manager.orders') }}"
           class="flex items-center justify-between gap-6 bg-slate-900 px-6 py-5 text-white hover:bg-slate-800 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-blue-400">
            <span>
                <span class="block text-lg font-semibold">Менеджер</span>
                <span class="mt-0.5 block text-sm text-slate-300">Видит и меняет все заказы</span>
            </span>
            <span class="shrink-0 text-sm font-medium">Открыть кабинет</span>
        </a>
    </div>

    <p class="mt-6 max-w-xl text-sm leading-relaxed text-slate-500">
        Вход без пароля: доступ разделён по адресу вкладки и работает только
        в демонстрации. Реквизиты и документы учебные, счёт не предназначен
        для оплаты.
    </p>
</div>
@endsection
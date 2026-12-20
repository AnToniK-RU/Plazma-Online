<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Plazma')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-900 antialiased">
    @php
        $nav = [
            ['label' => 'Клиент 1', 'url' => route('demo.client.orders', 1), 'active' => request()->is('demo/client/1')],
            ['label' => 'Клиент 2', 'url' => route('demo.client.orders', 2), 'active' => request()->is('demo/client/2')],
            ['label' => 'Менеджер', 'url' => route('demo.manager.orders'), 'active' => request()->is('demo/manager*')],
        ];
    @endphp

    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-6 py-4">
            <a href="{{ route('home') }}" class="text-xl font-bold tracking-tight text-blue-700">
                PLAZMA
            </a>

            <nav class="flex items-center gap-5 text-sm">
                @foreach ($nav as $item)
                    <a href="{{ $item['url'] }}"
                       @if ($item['active']) aria-current="page" @endif
                       class="{{ $item['active'] ? 'font-semibold text-blue-700' : 'text-slate-600 hover:text-blue-700' }}">
                        {{ $item['label'] }}
                    </a>
                @endforeach
            </nav>
        </div>
    </header>

    <main class="mx-auto max-w-7xl px-6 py-8">
        @yield('content')
    </main>
</body>
</html>
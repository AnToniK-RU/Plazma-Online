<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Plazma')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-900">
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-7xl items-center justify-between px-6 py-4">
            <a href="/" class="text-xl font-bold tracking-tight text-blue-700">
                PLAZMA
            </a>

            <nav class="flex items-center gap-5 text-sm">
                <a href="/demo/client/client-1" class="text-slate-600 hover:text-blue-700">
                    Кабинет клиента
                </a>
                <a href="/demo/manager" class="text-slate-600 hover:text-blue-700">
                    Кабинет менеджера
                </a>
            </nav>
        </div>
    </header>

    <main class="mx-auto max-w-7xl px-6 py-8">
        @yield('content')
    </main>
</body>
</html>

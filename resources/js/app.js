import Alpine from 'alpinejs';

// Проверка версии заказа на странице клиента.
// Раз в `interval` мс спрашиваем у сервера версию заказа; если она изменилась,
// перезагружаем страницу целиком. На скрытой вкладке опрос приостанавливается.
Alpine.data('orderPoller', ({ url, version, interval = 7000 }) => ({
    version,
    checkedAt: null,
    checking: false,
    failed: false,
    updating: false,
    timer: null,

    init() {
        this.schedule();

        document.addEventListener('visibilitychange', () => {
            this.stop();

            if (! document.hidden) {
                // Вернулись на вкладку: проверяем сразу, затем продолжаем по таймеру.
                this.check().then(() => this.schedule());
            }
        });
    },

    get statusText() {
        if (this.updating) return 'Есть изменения, обновляем страницу…';
        if (this.failed) return 'Не удалось проверить обновления. Пробуем снова.';
        if (this.checkedAt) return `Страница обновляется автоматически. Проверено в ${this.checkedAt}.`;

        return 'Страница обновляется автоматически.';
    },

    schedule() {
        this.stop();

        if (document.hidden || this.updating) return;

        this.timer = setTimeout(async () => {
            await this.check();
            this.schedule();
        }, interval);
    },

    stop() {
        clearTimeout(this.timer);
        this.timer = null;
    },

    async refresh() {
        this.stop();
        await this.check();
        this.schedule();
    },

    async check() {
        if (this.checking || this.updating) return;

        this.checking = true;

        try {
            const response = await fetch(url, {
                headers: { Accept: 'application/json' },
                cache: 'no-store',
            });

            if (! response.ok) throw new Error(`HTTP ${response.status}`);

            const data = await response.json();

            this.failed = false;
            this.checkedAt = new Date().toLocaleTimeString('ru-RU');

            if (data.version !== this.version) {
                this.updating = true;
                window.location.reload();
            }
        } catch (error) {
            this.failed = true;
        } finally {
            this.checking = false;
        }
    },
}));

window.Alpine = Alpine;
Alpine.start();
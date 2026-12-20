<?php

return [
    // Этапы, которые видит покупатель. «Заказ отменён» в цепочку не входит.
    'tracker' => ['received', 'processing', 'offer_ready', 'completed'],

    'processing_statuses' => [
        'received' => [
            'label' => 'Заявка получена',
            'description' => 'Мы получили вашу заявку. Скоро менеджер возьмёт её в работу.',
            'tone' => 'slate',
        ],
        'processing' => [
            'label' => 'Подбираем товары',
            'description' => 'Менеджер подбирает товары поставщиков и рассчитывает цены. Пока подбор не закончен, итоговая сумма может измениться.',
            'tone' => 'blue',
        ],
        'offer_ready' => [
            'label' => 'Предложение готово',
            'description' => 'Подбор завершён: товары, цены и сроки отгрузки указаны ниже.',
            'action' => 'Проверьте предложение, скачайте счёт и оплатите его.',
            'tone' => 'amber',
        ],
        'completed' => [
            'label' => 'Заказ выполнен',
            'description' => 'Заказ выполнен. Спасибо!',
            'tone' => 'green',
        ],
        'cancelled' => [
            'label' => 'Заказ отменён',
            'description' => 'Заказ отменён и больше не обрабатывается. Если это ошибка, свяжитесь с менеджером.',
            'tone' => 'red',
        ],
    ],

    'payment_statuses' => [
        'unpaid' => ['label' => 'Не оплачен', 'tone' => 'slate'],
        'paid' => ['label' => 'Оплачен', 'tone' => 'green'],
    ],

    'matching_statuses' => [
        'matched' => ['label' => 'Подобрано', 'tone' => 'green'],
        'pending' => ['label' => 'Ожидает подбора', 'tone' => 'amber'],
    ],

	// Подписи кнопок менеджера. Ключ — целевой статус обработки или «paid» для оплаты.
    'manager_actions' => [
        'processing' => 'Взять в работу',
        'offer_ready' => 'Предложение готово',
		'offer_ready>processing' => 'Вернуть в работу',
        'completed' => 'Отметить выполненным',
        'cancelled' => 'Отменить заказ',
        'paid' => 'Отметить оплаченным',
    ],
];
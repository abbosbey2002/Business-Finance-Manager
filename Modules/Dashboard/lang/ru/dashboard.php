<?php

declare(strict_types=1);

return [
    'nav' => [
        'overview' => 'Обзор',
        'transactions' => 'Операции',
        'analytics' => 'Аналитика',
        'categories' => 'Категории',
        'settings' => 'Настройки',
        'logout' => 'Выйти',
    ],
    'overview' => [
        'title' => 'Обзор',
        'subtitle' => 'Финансовое состояние компании за этот месяц.',
        'kpi' => [
            'income' => 'Доход',
            'expense' => 'Расход',
            'net' => 'Чистый поток',
            'vs_last_month' => 'к прошлому месяцу',
        ],
        'recent_title' => 'Последние операции',
        'recent_empty' => 'Операций пока нет.',
        'breakdown_title' => 'Топ категорий расходов',
        'breakdown_empty' => 'В этом периоде расходов нет.',
    ],
    'transactions' => [
        'title' => 'Операции',
        'subtitle' => 'Список доходов и расходов.',
        'filters' => [
            'all' => 'Все',
            'all_types' => 'Все типы',
            'all_categories' => 'Все категории',
            'income' => 'Доход',
            'expense' => 'Расход',
            'this_month' => 'Этот месяц',
            'last_month' => 'Прошлый месяц',
            'this_year' => 'Этот год',
        ],
        'table' => [
            'date' => 'Дата',
            'category' => 'Категория',
            'note' => 'Комментарий',
            'amount' => 'Сумма',
            'source' => 'Источник',
        ],
        'empty' => [
            'title' => 'Операций пока нет',
            'description' => 'Добавьте первую операцию через Telegram-бота или дашборд.',
        ],
    ],
    'analytics' => [
        'title' => 'Аналитика',
        'subtitle' => 'Динамика доходов и расходов, разбивка по категориям.',
        'cashflow' => 'Cash-flow (90 дней)',
        'breakdown' => 'Расходы по категориям',
        'empty' => 'Недостаточно данных для аналитики. Добавьте несколько операций.',
    ],
    'categories' => [
        'title' => 'Категории',
        'subtitle' => 'Системные и ваши собственные категории.',
        'system' => 'Системные',
        'custom' => 'Свои',
        'income' => 'Доход',
        'expense' => 'Расход',
    ],
    'settings' => [
        'title' => 'Настройки',
        'subtitle' => 'Компания, язык и интеграция с Telegram.',
        'company' => 'Компания',
        'language' => 'Язык',
        'telegram' => 'Подключение Telegram',
        'telegram_linked' => 'Telegram подключён',
        'telegram_not_linked' => 'Telegram пока не подключён',
    ],
];

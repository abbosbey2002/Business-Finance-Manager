<?php

declare(strict_types=1);

return [
    'nav' => [
        'overview' => 'Bosh sahifa',
        'transactions' => 'Tranzaksiyalar',
        'analytics' => 'Tahlil',
        'categories' => 'Kategoriyalar',
        'settings' => 'Sozlamalar',
        'logout' => 'Chiqish',
    ],
    'overview' => [
        'title' => 'Bosh sahifa',
        'subtitle' => 'Bu oyning moliyaviy holati &mdash; bir qarashda.',
        'kpi' => [
            'income' => 'Daromad',
            'expense' => 'Xarajat',
            'net' => 'Sof oqim',
            'vs_last_month' => "o'tgan oyga nisbatan",
        ],
        'recent_title' => "So'nggi tranzaksiyalar",
        'recent_empty' => 'Hali tranzaksiyalar mavjud emas.',
        'breakdown_title' => 'Top kategoriyalar (xarajat)',
        'breakdown_empty' => 'Bu davrda xarajat yozuvi yo\'q.',
    ],
    'transactions' => [
        'title' => 'Tranzaksiyalar',
        'subtitle' => "Daromad va xarajatlar ro'yxati.",
        'filters' => [
            'all' => 'Hammasi',
            'all_types' => 'Barcha turlar',
            'all_categories' => 'Barcha kategoriyalar',
            'income' => 'Daromad',
            'expense' => 'Xarajat',
            'this_month' => 'Bu oy',
            'last_month' => "O'tgan oy",
            'this_year' => 'Bu yil',
        ],
        'table' => [
            'date' => 'Sana',
            'category' => 'Kategoriya',
            'note' => 'Izoh',
            'amount' => 'Summa',
            'source' => 'Manba',
        ],
        'empty' => [
            'title' => "Bu yerda hali tranzaksiya yo'q",
            'description' => "Telegram bot orqali yoki dashboard'dan birinchi tranzaksiyangizni qayd qiling.",
        ],
    ],
    'analytics' => [
        'title' => 'Tahlil',
        'subtitle' => "Daromad-xarajat dinamikasi va kategoriyalar bo'yicha taqsimot.",
        'cashflow' => 'Cash-flow (90 kun)',
        'breakdown' => 'Kategoriyalar bo\'yicha xarajat',
        'empty' => "Tahlil uchun ma'lumot yetarli emas. Bir necha tranzaksiya qo'shing.",
    ],
    'categories' => [
        'title' => 'Kategoriyalar',
        'subtitle' => 'Tizim sukut bo\'yicha va sizning maxsus kategoriyalaringiz.',
        'system' => 'Tizim',
        'custom' => 'Maxsus',
        'income' => 'Daromad',
        'expense' => 'Xarajat',
    ],
    'settings' => [
        'title' => 'Sozlamalar',
        'subtitle' => 'Kompaniya, til va Telegram integratsiyasi.',
        'company' => 'Kompaniya',
        'language' => 'Til',
        'telegram' => 'Telegram bog\'lash',
        'telegram_linked' => 'Telegram bog\'langan',
        'telegram_not_linked' => "Telegram hali bog'lanmagan",
    ],
];

<?php

declare(strict_types=1);

return [
    'nav' => [
        'overview' => 'Overview',
        'transactions' => 'Transactions',
        'analytics' => 'Analytics',
        'categories' => 'Categories',
        'settings' => 'Settings',
        'logout' => 'Log out',
    ],
    'overview' => [
        'title' => 'Overview',
        'subtitle' => 'Your company at a glance for this month.',
        'kpi' => [
            'income' => 'Income',
            'expense' => 'Expense',
            'net' => 'Net flow',
            'vs_last_month' => 'vs last month',
        ],
        'recent_title' => 'Recent transactions',
        'recent_empty' => 'No transactions yet.',
        'breakdown_title' => 'Top spending categories',
        'breakdown_empty' => 'No expenses in this period.',
    ],
    'transactions' => [
        'title' => 'Transactions',
        'subtitle' => 'Income and expense ledger.',
        'filters' => [
            'all' => 'All',
            'all_types' => 'All types',
            'all_categories' => 'All categories',
            'income' => 'Income',
            'expense' => 'Expense',
            'this_month' => 'This month',
            'last_month' => 'Last month',
            'this_year' => 'This year',
        ],
        'table' => [
            'date' => 'Date',
            'category' => 'Category',
            'note' => 'Note',
            'amount' => 'Amount',
            'source' => 'Source',
        ],
        'empty' => [
            'title' => 'No transactions yet',
            'description' => 'Log your first transaction via the Telegram bot or right here in the dashboard.',
        ],
    ],
    'analytics' => [
        'title' => 'Analytics',
        'subtitle' => 'Cash-flow trend and category breakdown.',
        'cashflow' => 'Cash-flow (90 days)',
        'breakdown' => 'Spending by category',
        'empty' => 'Not enough data yet. Add a few transactions to see the analytics.',
    ],
    'categories' => [
        'title' => 'Categories',
        'subtitle' => 'System defaults and your custom categories.',
        'system' => 'System',
        'custom' => 'Custom',
        'income' => 'Income',
        'expense' => 'Expense',
    ],
    'settings' => [
        'title' => 'Settings',
        'subtitle' => 'Company, language, and Telegram integration.',
        'company' => 'Company',
        'language' => 'Language',
        'telegram' => 'Telegram link',
        'telegram_linked' => 'Telegram linked',
        'telegram_not_linked' => 'Telegram not linked yet',
    ],
];

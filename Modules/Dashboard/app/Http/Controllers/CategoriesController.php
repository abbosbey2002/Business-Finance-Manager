<?php

declare(strict_types=1);

namespace Modules\Dashboard\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Category\Services\Contracts\CategoryService;

final class CategoriesController
{
    public function __construct(private readonly CategoryService $categories) {}

    public function __invoke(Request $request): View
    {
        $company = $request->user()->currentCompany;
        if ($company === null) {
            return view('dashboard::pages.no-company');
        }

        $all = $this->categories->forCompany($company);

        return view('dashboard::pages.categories', [
            'expense_system' => $all->where('type', 'expense')->where('is_system', true)->values(),
            'income_system' => $all->where('type', 'income')->where('is_system', true)->values(),
            'expense_custom' => $all->where('type', 'expense')->where('is_system', false)->values(),
            'income_custom' => $all->where('type', 'income')->where('is_system', false)->values(),
        ]);
    }
}

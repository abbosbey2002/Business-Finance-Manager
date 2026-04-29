<?php

declare(strict_types=1);

namespace Modules\Dashboard\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Forecast\Models\ForecastAlert;
use Modules\Forecast\Models\ForecastThreshold;
use Modules\Forecast\Services\AlertMessageBuilder;
use Modules\Forecast\Services\Contracts\ForecastService;

/**
 * Cash-flow forecast page.
 *
 * Renders a 30/60/90-day projection (with confidence band), the detected
 * recurrence streams used to build it, the threshold-edit form, and a history
 * of past breach alerts. Every number flows from the {@see ForecastService};
 * the controller never computes balances itself.
 */
final class ForecastController
{
    public function __construct(
        private readonly ForecastService $forecasts,
        private readonly AlertMessageBuilder $messages,
    ) {}

    public function index(Request $request): View
    {
        $company = $request->user()->currentCompany;
        if ($company === null) {
            return view('dashboard::pages.no-company');
        }

        /** @var ForecastThreshold $threshold */
        $threshold = ForecastThreshold::query()
            ->firstOrCreate(
                ['company_id' => $company->id],
                [
                    'min_balance_minor' => 0,
                    'horizon_days' => 30,
                    'notify_within_days' => 14,
                    'is_active' => true,
                ],
            );

        $horizon = (int) $request->integer('horizon', $threshold->horizon_days);
        $horizon = max(7, min(90, $horizon));

        $forecast = $this->forecasts->project(
            $company,
            $horizon,
            $threshold->min_balance_minor,
        );

        $alerts = ForecastAlert::query()
            ->where('company_id', $company->id)
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        $summary = $this->messages->summary(
            $forecast,
            $threshold->min_balance_minor,
            app()->getLocale(),
        );

        return view('dashboard::pages.forecast', [
            'company' => $company,
            'forecast' => $forecast,
            'threshold' => $threshold,
            'alerts' => $alerts,
            'summary' => $summary,
            'horizon' => $horizon,
            'currency' => $company->default_currency,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $company = $request->user()->currentCompany;
        if ($company === null) {
            return redirect()->route('dashboard.forecast');
        }

        $data = $request->validate([
            'min_balance_major' => 'required|numeric|min:0|max:1000000000',
            'horizon_days' => 'required|integer|min:7|max:90',
            'notify_within_days' => 'required|integer|min:1|max:60',
            'is_active' => 'nullable|in:0,1,on',
        ]);

        ForecastThreshold::query()->updateOrCreate(
            ['company_id' => $company->id],
            [
                'min_balance_minor' => (int) round(((float) $data['min_balance_major']) * 100),
                'horizon_days' => (int) $data['horizon_days'],
                'notify_within_days' => (int) $data['notify_within_days'],
                'is_active' => $request->boolean('is_active'),
            ],
        );

        return redirect()->route('dashboard.forecast')->with('toast', [
            'type' => 'success',
            'message' => __('dashboard::dashboard.forecast.toast.saved'),
        ]);
    }
}

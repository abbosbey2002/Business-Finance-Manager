<?php

declare(strict_types=1);

namespace Modules\Forecast\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Modules\Company\Models\Company;

/**
 * @property int $id
 * @property int $company_id
 * @property int $min_balance_minor
 * @property int $horizon_days
 * @property int $notify_within_days
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class ForecastThreshold extends Model
{
    protected $table = 'forecast_thresholds';

    /** @var list<string> */
    protected $fillable = [
        'company_id',
        'min_balance_minor',
        'horizon_days',
        'notify_within_days',
        'is_active',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'min_balance_minor' => 'integer',
            'horizon_days' => 'integer',
            'notify_within_days' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsTo<Company, $this> */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}

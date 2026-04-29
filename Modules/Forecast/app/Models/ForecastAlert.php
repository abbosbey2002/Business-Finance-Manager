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
 * @property int $threshold_id
 * @property Carbon $breach_date
 * @property int $projected_balance_minor
 * @property int $threshold_minor
 * @property string $currency
 * @property string $message
 * @property Carbon|null $sent_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class ForecastAlert extends Model
{
    protected $table = 'forecast_alerts';

    /** @var list<string> */
    protected $fillable = [
        'company_id',
        'threshold_id',
        'breach_date',
        'projected_balance_minor',
        'threshold_minor',
        'currency',
        'message',
        'sent_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'breach_date' => 'date',
            'projected_balance_minor' => 'integer',
            'threshold_minor' => 'integer',
            'sent_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Company, $this> */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /** @return BelongsTo<ForecastThreshold, $this> */
    public function threshold(): BelongsTo
    {
        return $this->belongsTo(ForecastThreshold::class, 'threshold_id');
    }
}

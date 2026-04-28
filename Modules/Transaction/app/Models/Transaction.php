<?php

declare(strict_types=1);

namespace Modules\Transaction\Models;

use App\Casts\MoneyMinorCast;
use App\Concerns\BelongsToCompany;
use App\Models\User;
use App\Support\Money;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Modules\Category\Models\Category;
use Modules\Transaction\Database\Factories\TransactionFactory;

/**
 * @property int $id
 * @property int $company_id
 * @property int $category_id
 * @property int $created_by_user_id
 * @property string $type
 * @property int $amount_minor
 * @property string $currency
 * @property int|null $original_amount_minor
 * @property string|null $original_currency
 * @property float|null $fx_rate
 * @property Carbon $occurred_on
 * @property string|null $note
 * @property string $source
 * @property array<string, mixed>|null $source_meta
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Money|null $amount
 * @property-read Money|null $original_amount
 */
class Transaction extends Model
{
    /** @use HasFactory<TransactionFactory> */
    use BelongsToCompany, HasFactory, SoftDeletes;

    public const TYPE_INCOME = 'income';

    public const TYPE_EXPENSE = 'expense';

    public const SOURCE_BOT = 'bot';

    public const SOURCE_DASHBOARD = 'dashboard';

    public const SOURCE_IMPORT = 'import';

    protected $table = 'transactions';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'company_id',
        'category_id',
        'created_by_user_id',
        'type',
        'amount_minor',
        'currency',
        'original_amount_minor',
        'original_currency',
        'fx_rate',
        'occurred_on',
        'note',
        'source',
        'source_meta',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount_minor' => 'integer',
            'original_amount_minor' => 'integer',
            'fx_rate' => 'float',
            'occurred_on' => 'date',
            'source_meta' => 'array',
            'amount' => MoneyMinorCast::class.':amount_minor,currency',
            'original_amount' => MoneyMinorCast::class.':original_amount_minor,original_currency',
        ];
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    /**
     * @return HasMany<TransactionEdit, $this>
     */
    public function edits(): HasMany
    {
        return $this->hasMany(TransactionEdit::class);
    }

    /**
     * @return HasMany<TransactionAttachment, $this>
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(TransactionAttachment::class);
    }

    protected static function newFactory(): TransactionFactory
    {
        return TransactionFactory::new();
    }
}

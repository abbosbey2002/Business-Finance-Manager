<?php

declare(strict_types=1);

namespace Modules\Category\Models;

use App\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Modules\Category\Database\Factories\CategoryFactory;

/**
 * @property int $id
 * @property int|null $company_id
 * @property int|null $parent_id
 * @property string $type
 * @property string $name
 * @property string $slug
 * @property string|null $color
 * @property string|null $icon
 * @property bool $is_system
 * @property bool $is_archived
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use BelongsToCompany, HasFactory, SoftDeletes;

    public const TYPE_INCOME = 'income';

    public const TYPE_EXPENSE = 'expense';

    protected $table = 'categories';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'company_id',
        'parent_id',
        'type',
        'name',
        'slug',
        'color',
        'icon',
        'is_system',
        'is_archived',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_system' => 'boolean',
            'is_archived' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * @return HasMany<Category, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /**
     * @return HasMany<CategoryTranslation, $this>
     */
    public function translations(): HasMany
    {
        return $this->hasMany(CategoryTranslation::class);
    }

    /**
     * Resolve the localized name for the given locale, falling back to the
     * model's `name` column when no translation exists.
     */
    public function localizedName(string $locale): string
    {
        $translation = $this->translations->firstWhere('locale', $locale);

        return $translation?->name ?? $this->name;
    }

    protected static function newFactory(): CategoryFactory
    {
        return CategoryFactory::new();
    }
}

<?php

declare(strict_types=1);

namespace Modules\Category\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $category_id
 * @property string $locale
 * @property string $name
 * @property string|null $description
 */
class CategoryTranslation extends Model
{
    protected $table = 'category_translations';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'category_id',
        'locale',
        'name',
        'description',
    ];

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}

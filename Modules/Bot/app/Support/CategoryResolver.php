<?php

declare(strict_types=1);

namespace Modules\Bot\Support;

use Illuminate\Support\Str;
use Modules\Category\Models\Category;
use Modules\Category\Services\Contracts\CategoryService;
use Modules\Company\Models\Company;

/**
 * Maps a free-form category hint (English label like "rent" or "groceries")
 * to a concrete {@see Category} for the company.
 *
 * Resolution order:
 *   1. exact slug match
 *   2. exact name match (case-insensitive)
 *   3. "contains" match against name or slug
 *   4. fallback to the first category of the same type
 *
 * If the company has *no* categories at all (shouldn't happen — system
 * defaults are seeded on company creation), returns null and the caller is
 * expected to surface an error to the user.
 */
final class CategoryResolver
{
    public function __construct(private readonly CategoryService $categories) {}

    public function resolve(Company $company, string $type, ?string $hint): ?Category
    {
        $available = $this->categories->forCompany($company, $type);

        if ($available->isEmpty()) {
            return null;
        }

        $hint = $hint !== null ? trim($hint) : '';
        if ($hint === '') {
            return $available->first();
        }

        $needleSlug = Str::slug($hint, '_');
        $needleLower = mb_strtolower($hint);

        foreach ($available as $category) {
            if ($category->slug === $needleSlug) {
                return $category;
            }
        }

        foreach ($available as $category) {
            if (mb_strtolower($category->name) === $needleLower) {
                return $category;
            }
        }

        foreach ($available as $category) {
            if (str_contains(mb_strtolower($category->name), $needleLower)
                || str_contains($category->slug, $needleSlug)
            ) {
                return $category;
            }
        }

        return $available->first();
    }
}

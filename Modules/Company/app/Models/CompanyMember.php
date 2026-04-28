<?php

declare(strict_types=1);

namespace Modules\Company\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Support\Carbon;
use Modules\Company\Database\Factories\CompanyMemberFactory;

/**
 * The pivot record between users and companies. Stores the user's role inside
 * the company plus invitation metadata.
 *
 * @property int $id
 * @property int $company_id
 * @property int $user_id
 * @property string $role
 * @property int|null $invited_by_user_id
 * @property Carbon|null $invited_at
 * @property Carbon|null $joined_at
 */
class CompanyMember extends Pivot
{
    /** @use HasFactory<CompanyMemberFactory> */
    use HasFactory;

    public const ROLE_OWNER = 'owner';

    public const ROLE_ACCOUNTANT = 'accountant';

    public const ROLE_STAFF = 'staff';

    public const ROLES = [self::ROLE_OWNER, self::ROLE_ACCOUNTANT, self::ROLE_STAFF];

    public $incrementing = true;

    protected $table = 'company_members';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'company_id',
        'user_id',
        'role',
        'invited_by_user_id',
        'invited_at',
        'joined_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'invited_at' => 'datetime',
            'joined_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function invitedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by_user_id');
    }

    protected static function newFactory(): CompanyMemberFactory
    {
        return CompanyMemberFactory::new();
    }
}

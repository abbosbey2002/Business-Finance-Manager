<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Modules\Company\Models\Company;
use Modules\Company\Models\CompanyMember;
use Modules\Transaction\Models\Transaction;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string|null $phone
 * @property string|null $telegram_id
 * @property bool $two_factor_enabled
 * @property string $language
 * @property string $timezone
 * @property int|null $current_company_id
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'telegram_id',
        'two_factor_enabled',
        'language',
        'timezone',
        'current_company_id',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'current_company_id' => 'integer',
            'two_factor_enabled' => 'boolean',
        ];
    }

    public function hasTelegramLinked(): bool
    {
        return $this->telegram_id !== null;
    }

    public function twoFactorRequired(): bool
    {
        return $this->two_factor_enabled === true && $this->hasTelegramLinked();
    }

    /**
     * Companies this user is a member of (regardless of role).
     *
     * @return BelongsToMany<Company, $this>
     */
    public function companies(): BelongsToMany
    {
        return $this->belongsToMany(Company::class, 'company_members')
            ->using(CompanyMember::class)
            ->withPivot(['role', 'invited_at', 'joined_at'])
            ->withTimestamps();
    }

    /**
     * The company the user is currently "looking at" in the dashboard.
     *
     * @return BelongsTo<Company, $this>
     */
    public function currentCompany(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'current_company_id');
    }

    /**
     * Transactions this user authored.
     *
     * @return HasMany<Transaction, $this>
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'created_by_user_id');
    }
}

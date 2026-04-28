<?php

declare(strict_types=1);

namespace Modules\Transaction\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Append-only audit row for every state change to a Transaction.
 *
 * @property int $id
 * @property int $transaction_id
 * @property int $edited_by_user_id
 * @property string $action
 * @property array<string, mixed> $changes
 * @property string|null $reason
 * @property Carbon $created_at
 */
class TransactionEdit extends Model
{
    public const ACTION_CREATED = 'created';

    public const ACTION_UPDATED = 'updated';

    public const ACTION_DELETED = 'deleted';

    public const ACTION_RESTORED = 'restored';

    /**
     * Audit log: insert-only, never update.
     */
    public const UPDATED_AT = null;

    protected $table = 'transaction_edits';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'transaction_id',
        'edited_by_user_id',
        'action',
        'changes',
        'reason',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'changes' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Transaction, $this>
     */
    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'edited_by_user_id');
    }
}

<?php

namespace App\Models;

use App\Enums\CancellationOutcome;
use App\Enums\CancellationReason;
use App\Enums\RetentionOffer;
use Database\Factories\CancellationAttemptFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One visit to the cancel flow: the reason given, the offers shown and
 * what the customer chose. An attempt with no outcome was abandoned.
 *
 * @property int $id
 * @property int $user_id
 * @property int|null $subscription_id
 * @property CancellationReason $reason
 * @property string|null $feedback
 * @property string|null $stripe_price
 * @property list<string> $offers_shown
 * @property CancellationOutcome|null $outcome
 * @property Carbon|null $resolved_at
 * @property Carbon $created_at
 * @property-read User $user
 * @property-read Subscription|null $subscription
 */
class CancellationAttempt extends Model
{
    /** @use HasFactory<CancellationAttemptFactory> */
    use HasFactory;

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'reason' => CancellationReason::class,
            'outcome' => CancellationOutcome::class,
            'offers_shown' => 'array',
            'resolved_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Subscription, $this>
     */
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function offered(RetentionOffer $offer): bool
    {
        return in_array($offer->value, $this->offers_shown, true);
    }

    public function resolve(CancellationOutcome $outcome): void
    {
        $this->forceFill(['outcome' => $outcome, 'resolved_at' => now()])->save();
    }

    /**
     * @param  Builder<CancellationAttempt>  $query
     */
    public function scopeUnresolved(Builder $query): void
    {
        $query->whereNull('outcome');
    }
}

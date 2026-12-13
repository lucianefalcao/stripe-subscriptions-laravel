<?php

namespace App\Models;

use App\Enums\StripeEventStatus;
use Illuminate\Database\Eloquent\Model;

/**
 * A webhook event as received from Stripe. Stored before processing so
 * that duplicates are detected and failures can be inspected and retried.
 *
 * @property int $id
 * @property string $stripe_event_id
 * @property string $type
 * @property \Illuminate\Support\Carbon $stripe_created_at
 * @property array<string, mixed> $payload
 * @property StripeEventStatus $status
 * @property int $attempts
 * @property string|null $error
 * @property \Illuminate\Support\Carbon|null $processed_at
 */
class StripeEvent extends Model
{
    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'status' => StripeEventStatus::class,
            'stripe_created_at' => 'datetime',
            'processed_at' => 'datetime',
        ];
    }

    public function isFinished(): bool
    {
        return in_array($this->status, [StripeEventStatus::Processed, StripeEventStatus::Skipped], true);
    }

    public function markAs(StripeEventStatus $status, ?string $error = null): void
    {
        $this->forceFill([
            'status' => $status,
            'error' => $error,
            'processed_at' => $status === StripeEventStatus::Failed ? null : now(),
        ])->save();
    }
}

<?php

namespace App\Filament\Widgets;

use App\Enums\CancellationOutcome;
use App\Enums\StripeEventStatus;
use App\Models\CancellationAttempt;
use App\Models\StripeEvent;
use App\Models\Subscription;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class BillingOverview extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $since = now()->subDays(30);

        $resolved = CancellationAttempt::query()
            ->where('created_at', '>=', $since)
            ->whereNotNull('outcome')
            ->pluck('outcome');

        $saved = $resolved->filter(fn (CancellationOutcome $outcome): bool => $outcome->retained())->count();
        $saveRate = $resolved->isEmpty() ? null : (int) round($saved / $resolved->count() * 100);

        return [
            Stat::make('Active subscriptions', Subscription::query()->where('stripe_status', 'active')->whereNull('ends_at')->count()),
            Stat::make('Saved by the cancel flow (30 days)', $saveRate === null ? '—' : $saveRate.'%')
                ->description($saved.' of '.$resolved->count().' customers stayed'),
            Stat::make('Failed webhook events', StripeEvent::query()->where('status', StripeEventStatus::Failed)->count())
                ->color('danger'),
        ];
    }
}

<?php

use App\Billing\AvailableOffer;
use App\Billing\RetentionOfferPolicy;
use App\Enums\CancellationOutcome;
use App\Enums\CancellationReason;
use App\Enums\RetentionOffer;
use App\Models\CancellationAttempt;
use App\Models\Subscription;

/**
 * @return list<string>
 */
function offerNames(Subscription $subscription, CancellationReason $reason): array
{
    return array_map(
        fn (AvailableOffer $offer): string => $offer->offer->value,
        app(RetentionOfferPolicy::class)->offersFor($subscription->owner, $subscription, $reason),
    );
}

it('puts the offer that answers the reason first', function (CancellationReason $reason, array $expected) {
    $subscription = Subscription::factory()->onPrice('pro', 'monthly')->create();

    expect(offerNames($subscription, $reason))->toBe($expected);
})->with([
    'too expensive' => [CancellationReason::TooExpensive, ['discount', 'downgrade', 'pause']],
    'not using it' => [CancellationReason::NotUsingEnough, ['downgrade', 'pause', 'discount']],
    'needs a break' => [CancellationReason::Temporary, ['pause', 'discount', 'downgrade']],
]);

it('does not offer a downgrade from the cheapest plan', function () {
    $subscription = Subscription::factory()->onPrice('starter', 'monthly')->create();

    expect(offerNames($subscription, CancellationReason::TooExpensive))->toBe(['discount', 'pause']);
});

it('does not offer a pause on yearly plans', function () {
    $subscription = Subscription::factory()->onPrice('pro', 'yearly')->create();

    expect(offerNames($subscription, CancellationReason::Temporary))->toBe(['discount', 'downgrade']);
});

it('does not offer a pause while the subscription is already paused', function () {
    $subscription = Subscription::factory()->create(['pause_resumes_at' => now()->addWeek()]);

    expect(offerNames($subscription, CancellationReason::Temporary))->not->toContain('pause');
});

it('offers the discount only once per customer', function () {
    $subscription = Subscription::factory()->create();
    CancellationAttempt::factory()->for($subscription)->for($subscription->owner)->resolved(CancellationOutcome::Discounted)->create();

    expect(offerNames($subscription, CancellationReason::TooExpensive))->not->toContain('discount');
});

it('offers a pause again only after the cooldown', function () {
    $subscription = Subscription::factory()->create();
    $pause = CancellationAttempt::factory()->for($subscription)->for($subscription->owner)->resolved(CancellationOutcome::Paused)->create();

    expect(offerNames($subscription, CancellationReason::Temporary))->not->toContain('pause');

    $pause->forceFill(['resolved_at' => now()->subMonths(13)])->save();

    expect(offerNames($subscription, CancellationReason::Temporary))->toContain('pause');
});

it('offers no discount when no retention coupon is configured', function () {
    config(['billing.retention.coupon' => null]);
    $subscription = Subscription::factory()->create();

    expect(offerNames($subscription, CancellationReason::TooExpensive))->toBe(['downgrade', 'pause']);
});

it('describes the downgrade with the cheaper plan and its price', function () {
    $subscription = Subscription::factory()->onPrice('pro', 'monthly')->create();

    $offer = app(RetentionOfferPolicy::class)->find(RetentionOffer::Downgrade, $subscription->owner, $subscription);

    expect($offer->headline)->toBe('Switch to Starter for $9.00/month');
});

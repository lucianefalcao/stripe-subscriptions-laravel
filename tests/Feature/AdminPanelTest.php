<?php

use App\Enums\CancellationOutcome;
use App\Enums\StripeEventStatus;
use App\Filament\Widgets\BillingOverview;
use App\Models\CancellationAttempt;
use App\Models\StripeEvent;
use App\Models\Subscription;
use App\Models\User;
use Livewire\Livewire;

it('keeps customers out of the admin panel', function () {
    $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
});

it('shows admins the billing overview and every list', function () {
    $admin = User::factory()->admin()->create();
    $subscription = Subscription::factory()->create();
    CancellationAttempt::factory()->for($subscription)->for($subscription->owner)->resolved(CancellationOutcome::Discounted)->create();
    StripeEvent::query()->create([
        'stripe_event_id' => 'evt_failed',
        'type' => 'customer.subscription.updated',
        'stripe_created_at' => now(),
        'payload' => ['id' => 'evt_failed'],
        'status' => StripeEventStatus::Failed,
        'error' => 'Something broke',
    ]);

    $this->actingAs($admin);

    $this->get('/admin')->assertOk();
    $this->get('/admin/subscriptions')->assertOk()->assertSee($subscription->owner->email);
    $this->get('/admin/cancellation-attempts')->assertOk()->assertSee('Discounted');
    $this->get('/admin/stripe-events')->assertOk()->assertSee('customer.subscription.updated');
});

it('reports how many customers the cancel flow saved', function () {
    $this->actingAs(User::factory()->admin()->create());

    foreach ([CancellationOutcome::Discounted, CancellationOutcome::Paused, CancellationOutcome::Cancelled, CancellationOutcome::Downgraded] as $outcome) {
        CancellationAttempt::factory()->resolved($outcome)->create();
    }
    CancellationAttempt::factory()->create(); // abandoned, not counted

    Livewire::test(BillingOverview::class)
        ->assertSee('Saved by the cancel flow')
        ->assertSee('75%')
        ->assertSee('3 of 4 customers stayed');
});

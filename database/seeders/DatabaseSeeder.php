<?php

namespace Database\Seeders;

use App\Enums\CancellationOutcome;
use App\Enums\CancellationReason;
use App\Enums\RetentionOffer;
use App\Models\CancellationAttempt;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Local demo data. The Stripe ids are made up, so this data only makes
 * sense with BILLING_GATEWAY=fake or for looking around the admin panel.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::factory()->admin()->create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
        ]);

        User::factory()->create([
            'name' => 'Demo Customer',
            'email' => 'customer@example.com',
        ]);

        Subscription::factory()->count(6)->create();
        Subscription::factory()->count(4)->onPrice('starter', 'monthly')->create();
        Subscription::factory()->count(3)->onPrice('pro', 'yearly')->create();
        Subscription::factory()->count(2)->cancelled()->create();

        $outcomes = [
            CancellationOutcome::Discounted, CancellationOutcome::Paused, CancellationOutcome::Downgraded,
            CancellationOutcome::Cancelled, CancellationOutcome::Cancelled, CancellationOutcome::Discounted,
        ];

        foreach ($outcomes as $outcome) {
            CancellationAttempt::factory()->resolved($outcome)->create();
        }

        CancellationAttempt::factory()->create([
            'reason' => CancellationReason::TooExpensive,
            'offers_shown' => [RetentionOffer::Discount->value, RetentionOffer::Downgrade->value],
        ]);
    }
}

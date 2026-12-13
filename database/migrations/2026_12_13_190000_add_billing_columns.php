<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false)->after('password');
        });

        Schema::table('subscriptions', function (Blueprint $table) {
            // Timestamp (Stripe's `created`) of the newest event applied to this row.
            // Older events that arrive late are skipped instead of overwriting newer state.
            $table->timestamp('stripe_event_at')->nullable()->after('ends_at');
            $table->timestamp('pause_resumes_at')->nullable()->after('stripe_event_at');
        });
    }

    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropColumn(['stripe_event_at', 'pause_resumes_at']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_admin');
        });
    }
};

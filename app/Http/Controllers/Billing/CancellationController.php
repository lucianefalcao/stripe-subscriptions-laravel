<?php

namespace App\Http\Controllers\Billing;

use App\Billing\CancellationFlow;
use App\Enums\CancellationOutcome;
use App\Enums\CancellationReason;
use App\Enums\RetentionOffer;
use App\Http\Controllers\Controller;
use App\Models\CancellationAttempt;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;

class CancellationController extends Controller
{
    public function __construct(private readonly CancellationFlow $flow) {}

    /**
     * Step 1: ask why.
     */
    public function create(Request $request): View
    {
        $this->cancellableSubscription($request);

        return view('billing.cancel.reason', ['reasons' => CancellationReason::cases()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['required', Rule::enum(CancellationReason::class)],
            'feedback' => ['nullable', 'string', 'max:1000'],
        ]);

        /** @var User $user */
        $user = $request->user();

        $attempt = $this->flow->start(
            $user,
            $this->cancellableSubscription($request),
            CancellationReason::from($data['reason']),
            $data['feedback'] ?? null,
        );

        return redirect()->route('billing.cancel.offers', $attempt);
    }

    /**
     * Step 2: show the offers that fit the reason.
     */
    public function offers(Request $request, CancellationAttempt $attempt): View
    {
        $this->authorizeAttempt($request, $attempt);

        return view('billing.cancel.offers', [
            'attempt' => $attempt,
            'offers' => $this->flow->offersFor($attempt),
        ]);
    }

    /**
     * Step 3a: the customer takes an offer and stays.
     */
    public function accept(Request $request, CancellationAttempt $attempt, string $offer): RedirectResponse
    {
        $this->authorizeAttempt($request, $attempt);

        $retentionOffer = RetentionOffer::tryFrom($offer);
        abort_if($retentionOffer === null, 404);

        try {
            $outcome = $this->flow->accept($attempt, $retentionOffer);
        } catch (InvalidArgumentException $e) {
            return redirect()->route('billing.cancel.offers', $attempt)->withErrors(['offer' => $e->getMessage()]);
        }

        $message = match ($outcome) {
            CancellationOutcome::Paused => 'Your billing is paused. We will pick up where you left off.',
            CancellationOutcome::Downgraded => 'Your plan was changed. Thanks for staying!',
            CancellationOutcome::Discounted => 'Your discount was applied. Thanks for staying!',
            CancellationOutcome::Cancelled => 'Your subscription was cancelled.',
        };

        return redirect()->route('billing.show')->with('status', $message);
    }

    /**
     * Step 3b: the customer confirms the cancellation.
     */
    public function confirm(Request $request, CancellationAttempt $attempt): RedirectResponse
    {
        $this->authorizeAttempt($request, $attempt);

        $this->flow->cancel($attempt);

        return redirect()->route('billing.show')
            ->with('status', 'Your subscription is cancelled. You keep access until the end of the period you paid for.');
    }

    private function cancellableSubscription(Request $request): Subscription
    {
        /** @var User $user */
        $user = $request->user();
        $subscription = $user->billingSubscription();

        abort_unless($subscription !== null && $subscription->active() && ! $subscription->onGracePeriod(), 404);

        return $subscription;
    }

    private function authorizeAttempt(Request $request, CancellationAttempt $attempt): void
    {
        abort_unless($attempt->user_id === $request->user()?->id, 404);
        abort_unless($attempt->outcome === null, 404);
    }
}

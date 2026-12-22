<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Presentation\Livewire;

use App\Modules\Ordering\Application\DTOs\CheckoutChoices;
use App\Modules\Ordering\Application\DTOs\CheckoutQuote;
use App\Modules\Ordering\Application\Ports\CustomerProfiles;
use App\Modules\Ordering\Application\Queries\CheckoutOptionsQuery;
use App\Modules\Ordering\Application\UseCases\Checkout\QuoteCheckout;
use App\Modules\Ordering\Domain\Enums\OrderType;
use App\Modules\Ordering\Domain\Enums\PaymentMethod;
use App\Modules\Ordering\Domain\ValueObjects\AvailableTimes;
use App\Modules\Ordering\Domain\ValueObjects\RequestedTime;
use App\Modules\Ordering\Presentation\Support\CheckoutLabels;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * The checkout form (12.30 to 12.33). It holds only what the customer typed and chose; times,
 * prices and problems come from the QuoteCheckout use case and are read again on every change.
 */
final class CheckoutPage extends Component
{
    public const LATER = 'later';

    public string $name = '';

    public string $phone = '';

    public string $email = '';

    /** An OrderType value, because that is what a radio button sends. */
    public string $type = OrderType::Delivery->value;

    public string $zoneId = '';

    public string $locationId = '';

    public string $address = '';

    /** "asap" or "later"; empty until a branch is known. */
    public string $when = '';

    /** "2026-11-27" */
    public string $day = '';

    /** "18:30" */
    public string $slot = '';

    public string $notes = '';

    public string $paymentMethod = PaymentMethod::CashOnDelivery->value;

    private QuoteCheckout $quoteCheckout;

    private CheckoutOptionsQuery $options;

    private CheckoutLabels $labels;

    public function boot(QuoteCheckout $quoteCheckout, CheckoutOptionsQuery $options, CheckoutLabels $labels): void
    {
        $this->quoteCheckout = $quoteCheckout;
        $this->options = $options;
        $this->labels = $labels;
    }

    public function mount(CustomerProfiles $profiles): void
    {
        $userId = Auth::id();
        $profile = $userId === null ? null : $profiles->find((int) $userId);

        if ($profile !== null) {
            $this->name = $profile->name;
            $this->phone = $profile->phone;
            $this->email = $profile->email;
        }

        $options = $this->options->current();

        if ($options->zones === [] && $options->pickupBranches !== []) {
            $this->type = OrderType::Pickup->value;
        }
    }

    /** 18:30 on another day is another time, so it is chosen again. */
    public function updatedDay(): void
    {
        $this->slot = '';
    }

    public function render(): View
    {
        $quote = $this->quote();

        if ($this->settleTime($quote->times)) {
            $quote = $this->quote();
        }

        $options = $this->options->current();
        $problems = [];

        foreach ($quote->blockingProblems() as $problem) {
            $problems[$problem->field] = $problem->message;
        }

        return view('ordering::livewire.checkout-page', [
            'isCartEmpty' => $quote->cart->isEmpty(),
            'orderType' => $this->orderType(),
            'zones' => $this->labels->zones($options->zones),
            'branches' => $this->labels->branches($options->pickupBranches),
            'hasBranch' => $quote->branch !== null,
            'times' => $quote->times,
            'earliest' => $quote->times?->earliest === null ? null : $this->labels->moment($quote->times->earliest),
            'days' => $quote->times === null ? [] : $this->labels->days($quote->times),
            'slots' => $quote->times === null ? [] : $this->labels->slots($quote->times, $this->day),
            'problems' => $problems,
        ]);
    }

    private function quote(): CheckoutQuote
    {
        return $this->quoteCheckout->handle(new CheckoutChoices(
            $this->orderType(),
            $this->idFrom($this->locationId),
            $this->idFrom($this->zoneId),
            $this->when === self::LATER ? trim("{$this->day} {$this->slot}") : $this->when,
        ));
    }

    /**
     * Suggests a time as soon as the branch is known. A choice that became impossible stays, so that
     * the customer sees why; only a day that is over is replaced, and then the time is chosen again.
     * Returns whether something changed.
     */
    private function settleTime(?AvailableTimes $times): bool
    {
        if ($times === null || $times->isEmpty()) {
            return false;
        }

        $before = [$this->when, $this->day, $this->slot];

        if (! in_array($this->when, [RequestedTime::ASAP, self::LATER], true)) {
            $this->when = $times->isAsapPossible ? RequestedTime::ASAP : self::LATER;
        }

        $days = $this->labels->days($times);

        if ($this->when === self::LATER && ! isset($days[$this->day])) {
            $this->day = (string) array_key_first($days);
            $this->slot = '';
        }

        return $before !== [$this->when, $this->day, $this->slot];
    }

    private function orderType(): OrderType
    {
        return OrderType::tryFrom($this->type) ?? OrderType::Delivery;
    }

    /** What stands in a field of the browser is never trusted. */
    private function idFrom(string $value): ?int
    {
        return preg_match('/^[1-9]\d{0,17}$/D', $value) === 1 ? (int) $value : null;
    }
}

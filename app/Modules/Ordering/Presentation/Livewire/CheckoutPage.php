<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Presentation\Livewire;

use App\Modules\Ordering\Application\DTOs\AddressBook;
use App\Modules\Ordering\Application\DTOs\CheckoutChoices;
use App\Modules\Ordering\Application\DTOs\CheckoutQuote;
use App\Modules\Ordering\Application\DTOs\PlaceOrderInput;
use App\Modules\Ordering\Application\DTOs\SavedAddress;
use App\Modules\Ordering\Application\Ports\CustomerProfiles;
use App\Modules\Ordering\Application\Ports\SavedAddresses;
use App\Modules\Ordering\Application\Queries\CheckoutOptionsQuery;
use App\Modules\Ordering\Application\UseCases\Checkout\PlaceOrder;
use App\Modules\Ordering\Application\UseCases\Checkout\QuoteCheckout;
use App\Modules\Ordering\Domain\Enums\OrderType;
use App\Modules\Ordering\Domain\Enums\PaymentMethod;
use App\Modules\Ordering\Domain\ValueObjects\AvailableTimes;
use App\Modules\Ordering\Domain\ValueObjects\RequestedTime;
use App\Modules\Ordering\Presentation\Support\CheckoutLabels;
use App\Modules\Ordering\Presentation\Support\LastOrder;
use App\Modules\Shared\Domain\Exceptions\ValidationFailed;
use App\Modules\Shared\Domain\ValueObjects\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The checkout (12.30 to 12.36). It holds only what the customer typed and chose; times, prices
 * and problems come from the QuoteCheckout use case and are read again on every change.
 */
final class CheckoutPage extends Component
{
    public const LATER = 'later';

    public const NEW_ADDRESS = 'new';

    /** Problems that the page always shows while they exist, so they are no errors of a field. */
    private const ALWAYS_SHOWN = ['store', 'cart', 'minimum'];

    /**
     * Field of the use case => property. Livewire keeps an error for the next request only when it
     * has the name of a property. The other fields have the same name already.
     */
    private const PROPERTY_OF = [
        'delivery_zone_id' => 'zoneId',
        'location_id' => 'locationId',
        'delivery_address' => 'address',
        'time' => 'when',
        'recipient_name' => 'recipientName',
        'recipient_phone' => 'recipientPhone',
        'gift_message' => 'giftMessage',
    ];

    /** Which other messages are out of date when a property changes. */
    private const ALSO_RESETS = [
        'type' => ['zoneId', 'locationId', 'address', 'when'],
        'zoneId' => ['when'],
        'addressId' => ['address', 'zoneId', 'when'],
        'locationId' => ['when'],
        'day' => ['when'],
        'slot' => ['when'],
    ];

    /** The one-time key of this visit: a double click makes one order. */
    #[Locked]
    public string $key = '';

    /** The total on the page, in poisha. Locked: the browser cannot change it. */
    #[Locked]
    public int $seenTotal = 0;

    public string $name = '';

    public string $phone = '';

    public string $email = '';

    /** An OrderType value, because that is what a radio button sends. */
    public string $type = OrderType::Delivery->value;

    public string $zoneId = '';

    public string $locationId = '';

    /** The id of a saved address, or "new". Only for logged-in customers. */
    public string $addressId = self::NEW_ADDRESS;

    public string $address = '';

    /** Keep the new address for the next time. */
    public bool $saveAddress = false;

    /** "asap" or "later"; empty until a branch is known. */
    public string $when = '';

    /** "2026-11-27" */
    public string $day = '';

    /** "18:30" */
    public string $slot = '';

    public string $notes = '';

    /** Only asked, and only used, when a gift box is in the cart. */
    public string $recipientName = '';

    public string $recipientPhone = '';

    public string $giftMessage = '';

    public string $paymentMethod = PaymentMethod::CashOnDelivery->value;

    private QuoteCheckout $quoteCheckout;

    private CheckoutOptionsQuery $options;

    private CheckoutLabels $labels;

    private SavedAddresses $savedAddresses;

    public function boot(QuoteCheckout $quoteCheckout, CheckoutOptionsQuery $options, CheckoutLabels $labels, SavedAddresses $savedAddresses): void
    {
        $this->savedAddresses = $savedAddresses;
        $this->quoteCheckout = $quoteCheckout;
        $this->options = $options;
        $this->labels = $labels;
    }

    public function mount(CustomerProfiles $profiles): void
    {
        $this->key = (string) Str::uuid();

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

        // The default address comes first.
        $this->useAddress($this->addressBook()->addresses[0] ?? null);
    }

    public function updated(string $property): void
    {
        $this->resetErrorBag([$property, ...self::ALSO_RESETS[$property] ?? []]);
    }

    /** The browser sends only an id. It is looked up among the addresses of this customer. */
    public function updatedAddressId(): void
    {
        $this->useAddress($this->addressBook()->find($this->addressId));
    }

    /** 18:30 on another day is another time, so it is chosen again. */
    public function updatedDay(): void
    {
        $this->slot = '';
    }

    public function place(PlaceOrder $placeOrder, LastOrder $lastOrder): void
    {
        $this->resetErrorBag();
        $userId = Auth::id();

        try {
            $order = $placeOrder->handle(new PlaceOrderInput(
                $this->key,
                $userId === null ? null : (int) $userId,
                $this->choices(),
                $this->name,
                $this->phone,
                $this->email,
                $this->address,
                $this->notes,
                PaymentMethod::tryFrom($this->paymentMethod) ?? PaymentMethod::CashOnDelivery,
                Money::fromPoisha($this->seenTotal),
                $this->saveAddress && $this->addressId === self::NEW_ADDRESS,
                $this->recipientName,
                $this->recipientPhone,
                $this->giftMessage,
            ));
        } catch (ValidationFailed $failure) {
            foreach ($failure->errors() as $field => $messages) {
                if (! in_array($field, self::ALWAYS_SHOWN, true)) {
                    $this->addError(self::PROPERTY_OF[$field] ?? $field, $messages[0]);
                }
            }

            return;
        }

        $lastOrder->remember($order->number, $this->phone);
        $this->redirectRoute('orders.success');
    }

    public function render(): View
    {
        $quote = $this->quote();

        if ($this->settleTime($quote->times)) {
            $quote = $this->quote();
        }

        $options = $this->options->current();
        $addressBook = $this->addressBook();
        $problems = [];

        foreach ($quote->blockingProblems() as $problem) {
            // Not twice: after a click on the button the same text stands there as an error.
            if (! $this->getErrorBag()->has(self::PROPERTY_OF[$problem->field] ?? $problem->field)) {
                $problems[$problem->field] = $problem->message;
            }
        }

        $this->seenTotal = $quote->totals->total->poisha();

        return view('ordering::livewire.checkout-page', [
            'isCartEmpty' => $quote->cart->isEmpty(),
            'orderType' => $this->orderType(),
            'zones' => $this->labels->zones($options->zones),
            'branches' => $this->labels->branches($options->pickupBranches),
            'savedAddresses' => $addressBook->addresses,
            'canSaveAddress' => $addressBook->hasRoom,
            'hasBranch' => $quote->branch !== null,
            'times' => $quote->times,
            'earliest' => $quote->times?->earliest === null ? null : $this->labels->moment($quote->times->earliest),
            'days' => $quote->times === null ? [] : $this->labels->days($quote->times),
            'slots' => $quote->times === null ? [] : $this->labels->slots($quote->times, $this->day),
            'problems' => $problems,
            'cart' => $quote->cart,
            'totals' => $quote->totals,
            'hasZone' => $quote->zone !== null,
            'canOrder' => array_intersect_key($problems, array_flip(self::ALWAYS_SHOWN)) === [],
        ]);
    }

    private function addressBook(): AddressBook
    {
        $userId = Auth::id();

        return $userId === null ? AddressBook::none() : $this->savedAddresses->of((int) $userId);
    }

    /** Fills in the fields. Null: the customer types a new address; the zone stays as it is. */
    private function useAddress(?SavedAddress $address): void
    {
        $this->addressId = $address === null ? self::NEW_ADDRESS : (string) $address->id;
        $this->address = $address === null ? '' : $address->address;

        if ($address !== null) {
            $this->zoneId = (string) $address->zoneId;
        }
    }

    private function quote(): CheckoutQuote
    {
        return $this->quoteCheckout->handle($this->choices());
    }

    private function choices(): CheckoutChoices
    {
        return new CheckoutChoices(
            $this->orderType(),
            $this->idFrom($this->locationId),
            $this->idFrom($this->zoneId),
            $this->when === self::LATER ? trim("{$this->day} {$this->slot}") : $this->when,
        );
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

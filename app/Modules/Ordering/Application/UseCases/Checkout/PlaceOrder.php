<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Application\UseCases\Checkout;

use App\Modules\Ordering\Application\DTOs\CheckoutCartLine;
use App\Modules\Ordering\Application\DTOs\CheckoutQuote;
use App\Modules\Ordering\Application\DTOs\PlacedOrder;
use App\Modules\Ordering\Application\DTOs\PlaceOrderInput;
use App\Modules\Ordering\Application\Ports\CartReader;
use App\Modules\Ordering\Application\Ports\OrderNumberGenerator;
use App\Modules\Ordering\Application\Ports\SavedAddresses;
use App\Modules\Ordering\Application\Services\CheckoutReader;
use App\Modules\Ordering\Domain\Entities\Order;
use App\Modules\Ordering\Domain\Entities\OrderLine;
use App\Modules\Ordering\Domain\Enums\OrderType;
use App\Modules\Ordering\Domain\Repositories\OrderRepository;
use App\Modules\Ordering\Domain\ValueObjects\CustomerDetails;
use App\Modules\Ordering\Domain\ValueObjects\FulfilmentDetails;
use App\Modules\Ordering\Domain\ValueObjects\GiftDetails;
use App\Modules\Ordering\Domain\ValueObjects\IdempotencyKey;
use App\Modules\Shared\Application\Ports\Clock;
use App\Modules\Shared\Application\Ports\EventPublisher;
use App\Modules\Shared\Application\Ports\TransactionManager;
use App\Modules\Shared\Domain\Exceptions\ValidationFailed;
use App\Modules\Shared\Domain\ValueObjects\Money;
use App\Modules\Shared\Domain\ValueObjects\Quantity;
use Closure;

/**
 * Turns the cart into an order. One transaction: lock the cart, look for the one-time key, re-price,
 * check every rule, save the order with its copies, empty the cart. Events go out after the commit.
 * The address book comes last and outside: it can never undo an order.
 */
final class PlaceOrder
{
    public function __construct(
        private readonly CartReader $carts,
        private readonly CheckoutReader $checkout,
        private readonly OrderRepository $orders,
        private readonly OrderNumberGenerator $numbers,
        private readonly TransactionManager $transactions,
        private readonly EventPublisher $events,
        private readonly Clock $clock,
        private readonly SavedAddresses $addresses,
    ) {}

    public function handle(PlaceOrderInput $input): PlacedOrder
    {
        $key = IdempotencyKey::fromString($input->idempotencyKey);

        $placed = $this->transactions->run(function () use ($input, $key): PlacedOrder {
            // First the lock: a second click waits here, and then finds the order of the first one.
            $this->carts->lock();
            $existing = $this->orders->findByIdempotencyKey($key);

            if ($existing !== null) {
                return new PlacedOrder($existing->number()->value(), false);
            }

            $order = $this->order($input, $key);

            $this->orders->save($order);
            $this->carts->clear();
            // The publisher waits for the commit.
            $this->events->publish(...$order->releaseEvents());

            return new PlacedOrder($order->number()->value(), true);
        });

        if ($placed->isNew) {
            $this->saveAddress($input);
        }

        return $placed;
    }

    private function saveAddress(PlaceOrderInput $input): void
    {
        $zoneId = $input->choices->zoneId;

        if ($input->saveAddress && $input->userId !== null && $zoneId !== null && $input->choices->type === OrderType::Delivery) {
            $this->addresses->add($input->userId, $input->address, $zoneId);
        }
    }

    private function order(PlaceOrderInput $input, IdempotencyKey $key): Order
    {
        $quote = $this->checkout->read($input->choices);
        $errors = [];

        foreach ($quote->problems as $problem) {
            $errors[$problem->field][] = $problem->message;
        }

        $customer = $this->attempt($errors, fn (): CustomerDetails => CustomerDetails::fromInput($input->name, $input->phone, $input->email));
        $fulfilment = $this->attempt($errors, fn (): FulfilmentDetails => $this->fulfilment($input, $quote));

        $gift = $quote->cart->hasGiftBox()
            ? $this->attempt($errors, fn (): GiftDetails => GiftDetails::fromInput($input->recipientName, $input->recipientPhone, $input->giftMessage))
            : null;

        if ($errors === [] && ! $quote->totals->total->equals($input->seenTotal)) {
            $errors['total'][] = 'The total has changed. Check the new total and order again.';
        }

        if ($errors !== [] || $customer === null || $fulfilment === null) {
            throw ValidationFailed::withErrors($errors);
        }

        return Order::place(
            $this->numbers->next(),
            $key,
            $input->userId,
            $customer,
            $fulfilment,
            $gift,
            array_map($this->line(...), $quote->cart->lines),
            $quote->totals,
            $input->paymentMethod,
            $this->clock->now(),
        );
    }

    /**
     * Also checks the address and the notes when branch, zone or time are missing, so that the
     * customer sees everything at once. Those have their own errors, so nothing is ordered then.
     */
    private function fulfilment(PlaceOrderInput $input, CheckoutQuote $quote): FulfilmentDetails
    {
        $locationId = $quote->branch === null ? 0 : $quote->branch->id;
        $locationName = $quote->branch === null ? '' : $quote->branch->name;
        $scheduledAt = $quote->time?->at();

        if ($input->choices->type === OrderType::Pickup) {
            return FulfilmentDetails::pickup($locationId, $locationName, $scheduledAt, $input->notes);
        }

        return FulfilmentDetails::delivery(
            $locationId,
            $locationName,
            (int) $quote->zone?->id(),
            (string) $quote->zone?->details()->name,
            $input->address,
            $scheduledAt,
            $input->notes,
        );
    }

    private function line(CheckoutCartLine $line): OrderLine
    {
        $unitPrice = $line->unitPrice ?? Money::zero(); // never null here: such a line is a problem of the quote

        if ($line->isCombo()) {
            return OrderLine::combo($line->productId, $line->productName, $line->comboItems, $line->note, $unitPrice, Quantity::of($line->quantity));
        }

        return OrderLine::standard(
            $line->productId,
            $line->productName,
            (string) $line->variantLabel,
            (string) $line->kitchenStation,
            $line->options,
            $line->note,
            $unitPrice,
            Quantity::of($line->quantity),
            $line->choice,
        );
    }

    /**
     * @template TDetails
     *
     * @param  array<string, list<string>>  $errors
     * @param  Closure(): TDetails  $make
     * @return TDetails|null
     */
    private function attempt(array &$errors, Closure $make): mixed
    {
        try {
            return $make();
        } catch (ValidationFailed $failure) {
            foreach ($failure->errors() as $field => $messages) {
                $errors[$field] = [...$errors[$field] ?? [], ...$messages];
            }

            return null;
        }
    }
}

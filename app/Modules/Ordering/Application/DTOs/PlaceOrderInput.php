<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Application\DTOs;

use App\Modules\Ordering\Domain\Enums\PaymentMethod;
use App\Modules\Shared\Domain\ValueObjects\Money;

/**
 * The checkout form. The texts are what the customer typed.
 */
final readonly class PlaceOrderInput
{
    /**
     * @param  string  $idempotencyKey  made by the server when the checkout was opened
     * @param  ?int  $userId  the logged-in customer, never from the form
     * @param  Money  $seenTotal  the total on the page. It is only compared: if the real total is another one, nothing is ordered
     * @param  bool  $saveAddress  keep the address for the next time; ignored for guests and pickup
     * @param  string  $recipientName  who gets the gift; this and the next two are ignored without a gift box in the cart
     */
    public function __construct(
        public string $idempotencyKey,
        public ?int $userId,
        public CheckoutChoices $choices,
        public string $name,
        public string $phone,
        public string $email,
        public string $address,
        public string $notes,
        public PaymentMethod $paymentMethod,
        public Money $seenTotal,
        public bool $saveAddress = false,
        public string $recipientName = '',
        public string $recipientPhone = '',
        public string $giftMessage = '',
    ) {}
}

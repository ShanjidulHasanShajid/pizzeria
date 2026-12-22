<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Application\DTOs;

use App\Modules\Ordering\Domain\Entities\DeliveryZone;
use App\Modules\Ordering\Domain\ValueObjects\AvailableTimes;
use App\Modules\Ordering\Domain\ValueObjects\CheckoutProblem;
use App\Modules\Ordering\Domain\ValueObjects\OrderTotals;
use App\Modules\Ordering\Domain\ValueObjects\RequestedTime;
use App\Modules\Ordering\Domain\ValueObjects\ServingBranch;

/**
 * The checkout at this moment: what it would cost, when it can be ready, and what stands in the way.
 */
final readonly class CheckoutQuote
{
    /**
     * @param  ?ServingBranch  $branch  null until it is known
     * @param  ?DeliveryZone  $zone  null for pickup and until it is chosen
     * @param  ?AvailableTimes  $times  null until the branch is known
     * @param  ?RequestedTime  $time  null until it is chosen
     * @param  list<CheckoutProblem>  $problems
     */
    public function __construct(
        public CheckoutCart $cart,
        public OrderTotals $totals,
        public ?ServingBranch $branch,
        public ?DeliveryZone $zone,
        public ?AvailableTimes $times,
        public ?RequestedTime $time,
        public array $problems,
    ) {}

    public function canBePlaced(): bool
    {
        return $this->problems === [];
    }

    /**
     * What the customer should see while filling in the form.
     *
     * @return list<CheckoutProblem>
     */
    public function blockingProblems(): array
    {
        return array_values(array_filter($this->problems, fn (CheckoutProblem $problem): bool => ! $problem->isMissingChoice));
    }
}

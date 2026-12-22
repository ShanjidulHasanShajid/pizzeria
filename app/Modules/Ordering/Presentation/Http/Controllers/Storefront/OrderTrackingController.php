<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Presentation\Http\Controllers\Storefront;

use App\Modules\Ordering\Application\DTOs\TrackedOrder;
use App\Modules\Ordering\Application\UseCases\Checkout\TrackOrder;
use App\Modules\Ordering\Presentation\Http\Requests\TrackOrderRequest;
use App\Modules\Ordering\Presentation\Support\CheckoutLabels;
use App\Modules\Ordering\Presentation\Support\LastOrder;
use App\Modules\Ordering\Presentation\Support\OrderTimeline;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * An order for its customer: right after placing it, and later by number and phone.
 */
final class OrderTrackingController
{
    public function __construct(
        private readonly TrackOrder $trackOrder,
        private readonly OrderTimeline $timeline,
        private readonly CheckoutLabels $labels,
    ) {}

    /** Only for the visitor who placed the order. Everybody else gets the tracking form. */
    public function success(LastOrder $lastOrder): View|RedirectResponse
    {
        $placed = $lastOrder->find();
        $order = $placed === null ? null : $this->trackOrder->handle($placed);

        return $order === null
            ? redirect()->route('orders.track')
            : view('ordering::storefront.order-success', $this->viewData($order));
    }

    public function form(): View
    {
        return view('ordering::storefront.track-order');
    }

    public function track(TrackOrderRequest $request): View|RedirectResponse
    {
        $order = $this->trackOrder->handle($request->toInput());

        return $order === null
            ? redirect()->route('orders.track')->withInput()->withErrors(['number' => 'We found no order with this order number and mobile number. Please check both.'])
            : view('ordering::storefront.tracked-order', $this->viewData($order));
    }

    /**
     * @return array<string, mixed>
     */
    private function viewData(TrackedOrder $order): array
    {
        return [
            'order' => $order,
            'steps' => $this->timeline->steps($order),
            'wantedTime' => $order->scheduledAt === null ? 'As soon as possible' : $this->labels->moment($order->scheduledAt),
        ];
    }
}

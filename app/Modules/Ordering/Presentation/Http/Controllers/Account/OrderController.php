<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Presentation\Http\Controllers\Account;

use App\Modules\Ordering\Application\DTOs\CustomerOrderInput;
use App\Modules\Ordering\Application\DTOs\ReorderResult;
use App\Modules\Ordering\Application\Queries\CustomerOrderQuery;
use App\Modules\Ordering\Application\UseCases\Orders\ReorderOrder;
use App\Modules\Ordering\Presentation\Support\CheckoutLabels;
use App\Modules\Ordering\Presentation\Support\OrderTimeline;
use App\Modules\Shared\Domain\Exceptions\EntityNotFound;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;

/**
 * The orders of the customer who is logged in. An order of somebody else is a 404.
 */
final class OrderController
{
    public function __construct(private readonly CustomerOrderQuery $orders) {}

    public function index(Request $request): View
    {
        $page = $this->orders->table((int) Auth::id(), max(1, $request->integer('page', 1)));

        return view('ordering::account.index', [
            'orders' => new LengthAwarePaginator($page->items, $page->total, $page->perPage, $page->page, ['path' => $request->url()]),
        ]);
    }

    public function show(string $order, OrderTimeline $timeline, CheckoutLabels $labels): View
    {
        $found = $this->orders->order($this->input($order)) ?? abort(404);

        return view('ordering::account.show', [
            'order' => $found,
            'steps' => $timeline->steps($found),
            'wantedTime' => $found->scheduledAt === null ? 'As soon as possible' : $labels->moment($found->scheduledAt),
        ]);
    }

    public function reorder(string $order, ReorderOrder $reorderOrder): RedirectResponse
    {
        try {
            $result = $reorderOrder->handle($this->input($order));
        } catch (EntityNotFound) {
            abort(404);
        }

        return $this->afterReorder($result);
    }

    private function afterReorder(ReorderResult $result): RedirectResponse
    {
        $problems = implode(' ', $result->problems);

        if ($result->added === 0) {
            return back()->with('error', "Nothing was added to your cart. {$problems}");
        }

        $cart = redirect()->route('cart.show')->with('success', 'The items are in your cart, at the prices of today.');

        return $problems === '' ? $cart : $cart->with('status', "Not added: {$problems}");
    }

    private function input(string $order): CustomerOrderInput
    {
        return new CustomerOrderInput((int) Auth::id(), $order);
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Presentation\Http\Controllers\Admin;

use App\Modules\Ordering\Application\DTOs\Branch;
use App\Modules\Ordering\Application\Ports\Branches;
use App\Modules\Ordering\Application\Ports\SettingsReader;
use App\Modules\Ordering\Application\Queries\AdminOrderQuery;
use App\Modules\Ordering\Application\UseCases\Orders\CancelOrder;
use App\Modules\Ordering\Application\UseCases\Orders\ChangeOrderStatus;
use App\Modules\Ordering\Domain\Enums\OrderType;
use App\Modules\Ordering\Domain\Enums\PaymentStatus;
use App\Modules\Ordering\Domain\Exceptions\InvalidStatusChange;
use App\Modules\Ordering\Presentation\Http\Requests\CancelOrderRequest;
use App\Modules\Ordering\Presentation\Http\Requests\ChangeOrderStatusRequest;
use App\Modules\Ordering\Presentation\Support\CheckoutLabels;
use App\Modules\Ordering\Presentation\Support\OrderListFilter;
use App\Modules\Shared\Application\Ports\PdfGenerator;
use App\Modules\Shared\Domain\Exceptions\EntityNotFound;
use App\Modules\Shared\Domain\Exceptions\ValidationFailed;
use App\Modules\Shared\Presentation\Support\ValidationFailedTranslator;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * The orders for the staff: list, one order, its next step, cancelling, kitchen ticket, invoice.
 * Routes require "manage-orders".
 */
final class OrderController
{
    public function __construct(
        private readonly AdminOrderQuery $orders,
        private readonly CheckoutLabels $labels,
    ) {}

    public function index(Request $request, Branches $branches): View
    {
        return view('ordering::admin.orders.index', [
            // Only texts: ?q[]=x would be an array.
            'query' => array_filter($request->only(OrderListFilter::FIELDS), is_string(...)),
            'page' => max(1, $request->integer('page', 1)),
            'types' => $this->labelsOf(OrderType::cases()),
            'paymentStatuses' => $this->labelsOf(PaymentStatus::cases()),
            'branches' => array_column(array_map(fn (Branch $branch): array => [$branch->id, $branch->name], $branches->all()), 1, 0),
        ]);
    }

    public function show(int $order): View
    {
        return view('ordering::admin.orders.show', [
            'order' => $this->orders->order($order) ?? abort(404),
            'labels' => $this->labels,
        ]);
    }

    public function changeStatus(int $order, ChangeOrderStatusRequest $request, ChangeOrderStatus $changeStatus): RedirectResponse
    {
        return $this->run($order, fn () => $changeStatus->handle($request->toInput($order)), 'Status saved.');
    }

    public function cancel(int $order, CancelOrderRequest $request, CancelOrder $cancelOrder): RedirectResponse
    {
        return $this->run($order, fn () => $cancelOrder->handle($request->toInput($order)), 'Order cancelled.');
    }

    public function kitchenTicket(int $order): View
    {
        return view('ordering::admin.orders.kitchen-ticket', [
            'ticket' => $this->orders->kitchenTicket($order) ?? abort(404),
            'labels' => $this->labels,
        ]);
    }

    public function invoice(int $order, SettingsReader $settings, PdfGenerator $pdf): Response
    {
        $detail = $this->orders->order($order) ?? abort(404);
        $html = view('ordering::admin.orders.invoice', ['order' => $detail, 'shop' => $settings->shop()])->render();

        return response($pdf->fromHtml($html), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="invoice-'.$detail->number.'.pdf"',
        ]);
    }

    /**
     * @param  Closure(): void  $action
     */
    private function run(int $order, Closure $action, string $success): RedirectResponse
    {
        $back = redirect()->route('admin.orders.show', $order);

        try {
            $action();
        } catch (ValidationFailed $failure) {
            throw (new ValidationFailedTranslator)->toValidationException($failure);
        } catch (EntityNotFound) {
            abort(404);
        } catch (InvalidStatusChange $notAllowed) {
            return $back->with('error', $notAllowed->getMessage().' Maybe somebody else changed it a moment ago.');
        }

        return $back->with('success', $success);
    }

    /**
     * @param  array<int, OrderType|PaymentStatus>  $cases
     * @return array<string, string> value => label
     */
    private function labelsOf(array $cases): array
    {
        $labels = [];

        foreach ($cases as $case) {
            $labels[$case->value] = $case->label();
        }

        return $labels;
    }
}

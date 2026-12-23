<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Infrastructure\Persistence\Mappers;

use App\Modules\Ordering\Domain\Entities\Order;
use App\Modules\Ordering\Domain\Entities\OrderLine;
use App\Modules\Ordering\Domain\ValueObjects\CustomerDetails;
use App\Modules\Ordering\Domain\ValueObjects\FulfilmentDetails;
use App\Modules\Ordering\Domain\ValueObjects\GiftDetails;
use App\Modules\Ordering\Domain\ValueObjects\IdempotencyKey;
use App\Modules\Ordering\Domain\ValueObjects\LineChoice;
use App\Modules\Ordering\Domain\ValueObjects\OrderComboItem;
use App\Modules\Ordering\Domain\ValueObjects\OrderLineOption;
use App\Modules\Ordering\Domain\ValueObjects\OrderNumber;
use App\Modules\Ordering\Domain\ValueObjects\OrderTotals;
use App\Modules\Ordering\Domain\ValueObjects\StatusChange;
use App\Modules\Ordering\Infrastructure\Persistence\Models\Order as OrderModel;
use App\Modules\Ordering\Infrastructure\Persistence\Models\OrderLine as OrderLineModel;
use App\Modules\Ordering\Infrastructure\Persistence\Models\OrderStatusHistory as OrderStatusHistoryModel;
use App\Modules\Shared\Domain\ValueObjects\EmailAddress;
use App\Modules\Shared\Domain\ValueObjects\Money;
use App\Modules\Shared\Domain\ValueObjects\PhoneNumber;
use App\Modules\Shared\Domain\ValueObjects\Quantity;

/**
 * Translates between the three order tables and the Order aggregate.
 */
final class OrderMapper
{
    /**
     * The model must come with lines and history loaded.
     */
    public function toEntity(OrderModel $model): Order
    {
        return Order::reconstitute(
            $model->id,
            OrderNumber::fromString($model->order_number),
            IdempotencyKey::fromString($model->idempotency_key),
            $model->user_id,
            CustomerDetails::reconstitute(
                $model->customer_name,
                PhoneNumber::fromString($model->customer_phone),
                $model->customer_email === null ? null : EmailAddress::fromString($model->customer_email),
            ),
            FulfilmentDetails::reconstitute(
                $model->type,
                $model->location_id,
                $model->location_name,
                $model->delivery_zone_id,
                $model->zone_name,
                $model->delivery_address,
                $model->scheduled_at?->toDateTimeImmutable(),
                $model->notes,
            ),
            $model->recipient_name === null || $model->recipient_phone === null
                ? null
                : GiftDetails::reconstitute($model->recipient_name, PhoneNumber::fromString($model->recipient_phone), $model->gift_message),
            array_values($model->lines->map(fn (OrderLineModel $line): OrderLine => $this->toLine($line))->all()),
            OrderTotals::reconstitute(
                Money::fromPoisha($model->subtotal),
                Money::fromPoisha($model->discount),
                Money::fromPoisha($model->delivery_fee),
                Money::fromPoisha($model->vat),
                Money::fromPoisha($model->total),
            ),
            $model->payment_method,
            $model->payment_status,
            $model->status,
            $model->cancelled_reason,
            array_values($model->history->map(fn (OrderStatusHistoryModel $row): StatusChange => $this->toStatusChange($row))->all()),
            $model->created_at->toDateTimeImmutable(),
        );
    }

    /**
     * The orders columns of a new order.
     *
     * @return array<string, mixed>
     */
    public function toRow(Order $order): array
    {
        $customer = $order->customer();
        $fulfilment = $order->fulfilment();
        $gift = $order->gift();
        $totals = $order->totals();

        return [
            'order_number' => $order->number()->value(),
            'idempotency_key' => $order->idempotencyKey()->value(),
            'user_id' => $order->userId(),
            'customer_name' => $customer->name,
            'customer_phone' => $customer->phone->value(),
            'customer_email' => $customer->email?->value(),
            'type' => $fulfilment->type,
            'location_id' => $fulfilment->locationId,
            'location_name' => $fulfilment->locationName,
            'delivery_zone_id' => $fulfilment->zoneId,
            'zone_name' => $fulfilment->zoneName,
            'delivery_address' => $fulfilment->address,
            'scheduled_at' => $fulfilment->scheduledAt,
            'notes' => $fulfilment->notes,
            'recipient_name' => $gift?->recipientName,
            'recipient_phone' => $gift?->recipientPhone->value(),
            'gift_message' => $gift?->message,
            'subtotal' => $totals->subtotal->poisha(),
            'discount' => $totals->discount->poisha(),
            'delivery_fee' => $totals->deliveryFee->poisha(),
            'vat' => $totals->vat->poisha(),
            'total' => $totals->total->poisha(),
            'payment_method' => $order->paymentMethod(),
            ...$this->toStatusRow($order),
        ];
    }

    /**
     * The only orders columns that can change after placing.
     *
     * @return array<string, mixed>
     */
    public function toStatusRow(Order $order): array
    {
        return [
            'status' => $order->status(),
            'payment_status' => $order->paymentStatus(),
            'cancelled_reason' => $order->cancelledReason(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toLineRow(OrderLine $line): array
    {
        return [
            'type' => $line->type(),
            'product_id' => $line->productId(),
            'variant_id' => $line->choice()?->variantId,
            'product_name' => $line->productName(),
            'variant_label' => $line->variantLabel(),
            'kitchen_station' => $line->kitchenStation(),
            'options' => $this->optionsToJson($line->options()),
            'option_ids' => $line->choice()?->options,
            'combo_items' => $line->comboItems() === [] ? null : array_map($this->comboItemToJson(...), $line->comboItems()),
            'note' => $line->note(),
            'unit_price' => $line->unitPrice()->poisha(),
            'quantity' => $line->quantity()->value(),
            'line_total' => $line->lineTotal()->poisha(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toHistoryRow(StatusChange $change): array
    {
        return [
            'from_status' => $change->from,
            'to_status' => $change->to,
            'note' => $change->note,
            'changed_by' => $change->changedBy,
        ];
    }

    private function toLine(OrderLineModel $model): OrderLine
    {
        return OrderLine::reconstitute(
            $model->id,
            $model->type,
            $model->product_id,
            $model->product_name,
            $model->variant_label,
            $model->kitchen_station,
            $this->optionsFromJson($model->options),
            $model->note,
            Money::fromPoisha($model->unit_price),
            Quantity::of($model->quantity),
            $model->variant_id === null || $model->option_ids === null ? null : new LineChoice($model->variant_id, $model->option_ids),
            array_map($this->comboItemFromJson(...), $model->combo_items ?? []),
        );
    }

    /**
     * @return array{slot_id: int, slot: string, choice_id: int, name: string, variant: string, station: string, quantity: int, upcharge: int, options: list<array{group: string, name: string, price: int}>, option_ids: array<int, list<int>>}
     */
    private function comboItemToJson(OrderComboItem $item): array
    {
        return [
            'slot_id' => $item->slotId,
            'slot' => $item->slotName,
            'choice_id' => $item->choiceId,
            'name' => $item->productName,
            'variant' => $item->variantLabel,
            'station' => $item->kitchenStation,
            'quantity' => $item->quantity,
            'upcharge' => $item->upcharge->poisha(),
            'options' => $this->optionsToJson($item->options),
            'option_ids' => $item->optionIds,
        ];
    }

    /**
     * @param  array{slot_id: int, slot: string, choice_id: int, name: string, variant: string, station: string, quantity: int, upcharge: int, options: list<array{group: string, name: string, price: int}>, option_ids: array<int, list<int>>}  $item
     */
    private function comboItemFromJson(array $item): OrderComboItem
    {
        return new OrderComboItem(
            $item['slot_id'],
            $item['slot'],
            $item['choice_id'],
            $item['name'],
            $item['variant'],
            $item['station'],
            $item['quantity'],
            Money::fromPoisha($item['upcharge']),
            $this->optionsFromJson($item['options']),
            $item['option_ids'],
        );
    }

    /**
     * @param  list<OrderLineOption>  $options
     * @return list<array{group: string, name: string, price: int}>
     */
    private function optionsToJson(array $options): array
    {
        return array_map(fn (OrderLineOption $option): array => [
            'group' => $option->groupTitle,
            'name' => $option->name,
            'price' => $option->price->poisha(),
        ], $options);
    }

    /**
     * @param  list<array{group: string, name: string, price: int}>  $options
     * @return list<OrderLineOption>
     */
    private function optionsFromJson(array $options): array
    {
        return array_map(
            fn (array $option): OrderLineOption => new OrderLineOption($option['group'], $option['name'], Money::fromPoisha($option['price'])),
            $options,
        );
    }

    private function toStatusChange(OrderStatusHistoryModel $model): StatusChange
    {
        return new StatusChange($model->from_status, $model->to_status, $model->note, $model->changed_by, $model->created_at->toDateTimeImmutable());
    }
}

{{-- $order: AdminOrderDetail. $shop: ShopDetails. For DomPDF: tables instead of flex and grid, own styles, no Tailwind. --}}
@use('App\Modules\Ordering\Domain\Enums\OrderStatus')
@use('App\Modules\Ordering\Domain\Enums\OrderType')
@use('App\Modules\Ordering\Domain\ValueObjects\OrderLineOption')
@php
    $type = $order->fulfilment->type;
    $totals = $order->totals;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $order->number }}</title>
    <style>
        @page { margin: 18mm 16mm; }
        body { font-size: 10pt; line-height: 1.4; color: #1f1a17; }
        h1, h2, p { margin: 0; }
        h1 { font-size: 17pt; }
        h2 { font-size: 9pt; color: #6b5f58; }
        table { width: 100%; border-collapse: collapse; }
        td, th { padding: 0; text-align: left; vertical-align: top; }
        .block { margin-bottom: 9mm; }
        .half { width: 50%; }
        .right { text-align: right; }
        .muted { color: #6b5f58; font-size: 9pt; }
        .lines { white-space: pre-line; }
        .cancelled { margin-bottom: 7mm; border: 2px solid #a62819; padding: 2mm; text-align: center; font-size: 14pt; font-weight: bold; color: #a62819; }
        .items th { border-bottom: 1px solid #1f1a17; padding: 2mm 0; font-size: 9pt; }
        .items td { border-bottom: 1px solid #eadfd3; padding: 2.5mm 0; }
        .items tr { page-break-inside: avoid; }
        .items .number { width: 24mm; text-align: right; }
        .totals { width: 80mm; margin: 4mm 0 0 auto; page-break-inside: avoid; }
        .totals td { padding: 1mm 0; }
        .totals .sum td { border-top: 1px solid #1f1a17; padding-top: 2mm; font-size: 13pt; font-weight: bold; }
    </style>
</head>
<body>
    @if ($order->status === OrderStatus::Cancelled)
        <p class="cancelled">CANCELLED</p>
    @endif

    <table class="block">
        <tr>
            <td class="half">
                <h1>{{ $shop->name }}</h1>
                @foreach (array_filter([$shop->address, $shop->phone, $shop->email]) as $line)
                    <p class="muted">{{ $line }}</p>
                @endforeach
            </td>
            <td class="half right">
                <h1>Invoice</h1>
                <p><strong>{{ $order->number }}</strong></p>
                <p class="muted">{{ $order->placedAt->format('j F Y, g:i A') }}</p>
            </td>
        </tr>
    </table>

    <table class="block">
        <tr>
            <td class="half">
                <h2>Customer</h2>
                <p><strong>{{ $order->customer->name }}</strong></p>
                <p>{{ $order->customer->phone->value() }}</p>
                @if ($order->customer->email !== null)
                    <p>{{ $order->customer->email->value() }}</p>
                @endif
            </td>
            <td class="half">
                <h2>{{ $type->label() }}</h2>
                @if ($type === OrderType::Delivery)
                    <p class="lines">{{ $order->fulfilment->address }}</p>
                    <p>{{ $order->fulfilment->zoneName }}</p>
                @else
                    <p>{{ $order->fulfilment->locationName }}</p>
                @endif
                <p class="muted">{{ $order->paymentMethod->label($type) }}, {{ strtolower($order->paymentStatus->label()) }}</p>
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th>Item</th>
                <th class="number">Quantity</th>
                <th class="number">Price</th>
                <th class="number">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->lines as $line)
                <tr>
                    <td>
                        <strong>{{ $line->productName }}</strong>{{ $line->variantLabel === '' ? '' : ', '.$line->variantLabel }}
                        @foreach ($line->comboItems as $item)
                            <p class="muted">{{ $item->description() }}</p>
                        @endforeach
                        @if ($line->options !== [])
                            <p class="muted">{{ implode(', ', array_map(fn (OrderLineOption $option): string => $option->groupTitle.': '.$option->name, $line->options)) }}</p>
                        @endif
                    </td>
                    <td class="number">{{ $line->quantity }}</td>
                    <td class="number">@money($line->unitPrice)</td>
                    <td class="number">@money($line->lineTotal)</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr>
            <td>Subtotal</td>
            <td class="right">@money($totals->subtotal)</td>
        </tr>
        @if (! $totals->discount->isZero())
            <tr>
                <td>Discount</td>
                <td class="right">−@money($totals->discount)</td>
            </tr>
        @endif
        @if ($type === OrderType::Delivery)
            <tr>
                <td>Delivery</td>
                <td class="right">@if ($totals->deliveryFee->isZero()) Free @else @money($totals->deliveryFee) @endif</td>
            </tr>
        @endif
        @if (! $totals->isVatIncluded())
            <tr>
                <td>VAT</td>
                <td class="right">@money($totals->vat)</td>
            </tr>
        @endif
        <tr class="sum">
            <td>Total</td>
            <td class="right">@money($totals->total)</td>
        </tr>
        @if ($totals->isVatIncluded())
            <tr>
                <td colspan="2" class="right muted">(VAT and SD included)</td>
            </tr>
        @endif
    </table>
</body>
</html>

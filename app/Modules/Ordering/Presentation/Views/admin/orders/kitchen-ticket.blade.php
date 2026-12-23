{{-- $ticket: KitchenTicket. $labels: CheckoutLabels. A page of its own for a narrow receipt printer (80 mm). --}}
@use('App\Modules\Ordering\Domain\Enums\OrderStatus')
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Kitchen ticket {{ $ticket->number }}</title>
    @vite(['resources/css/app.css'])
    <style>@page { size: 80mm auto; margin: 3mm; }</style>
</head>
<body class="bg-white font-sans text-black">
    <main class="mx-auto max-w-[74mm] py-4 text-lg leading-snug print:py-0">
        <button type="button" onclick="window.print()" class="btn btn-primary btn-md mb-4 w-full print:hidden">Print</button>

        @if ($ticket->status === OrderStatus::Cancelled)
            <p class="mb-2 border-4 border-black p-2 text-center text-2xl font-bold">CANCELLED</p>
        @endif

        <h1 class="text-3xl font-bold">{{ $ticket->number }}</h1>
        <p class="text-2xl font-bold">{{ $ticket->type->label() }}</p>
        <p class="font-bold">{{ $ticket->scheduledAt === null ? 'As soon as possible' : 'For '.$labels->moment($ticket->scheduledAt) }}</p>
        <p class="text-base">{{ $ticket->customerName }}, ordered {{ $labels->moment($ticket->placedAt) }}</p>

        @if ($ticket->notes !== null)
            <p class="mt-2 whitespace-pre-line border-2 border-black p-2">{{ $ticket->notes }}</p>
        @endif

        @if ($ticket->giftFor !== null)
            <div class="mt-2 border-2 border-black p-2">
                <p class="font-bold">GIFT for {{ $ticket->giftFor }}</p>
                @if ($ticket->giftMessage !== null)
                    <p class="whitespace-pre-line">{{ $ticket->giftMessage }}</p>
                @endif
            </div>
        @endif

        @foreach ($ticket->stations as $station)
            <section class="mt-4 break-inside-avoid">
                <h2 class="border-b-2 border-black text-xl font-bold uppercase">{{ $station->name }}</h2>
                <ul>
                    @foreach ($station->lines as $line)
                        <li class="border-b border-dashed border-black py-2">
                            <p class="text-xl font-bold">{{ $line->quantity }} × {{ $line->productName }}</p>
                            <p>{{ $line->variantLabel }}</p>
                            @if ($line->combo !== null)
                                <p class="text-base">Part of: {{ $line->combo }}</p>
                            @endif
                            @foreach ($line->options as $option)
                                <p>{{ $option }}</p>
                            @endforeach
                            @if ($line->note !== null)
                                <p class="whitespace-pre-line font-bold">!! {{ $line->note }}</p>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>
        @endforeach
    </main>
</body>
</html>

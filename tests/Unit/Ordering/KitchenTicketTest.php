<?php

declare(strict_types=1);

use App\Modules\Ordering\Application\DTOs\KitchenTicket;
use App\Modules\Ordering\Application\DTOs\KitchenTicketLine;
use App\Modules\Ordering\Domain\ValueObjects\GiftDetails;
use Tests\Unit\Ordering\Fakes\SampleOrder;

it('groups the lines by kitchen station', function (): void {
    $ticket = KitchenTicket::fromOrder(SampleOrder::placed());
    [$oven, $fryer] = $ticket->stations;

    expect($ticket->number)->toBe('PZ-7K4M2Q')
        ->and($ticket->notes)->toBe('Ring twice')
        ->and($ticket->stations)->toHaveCount(2)
        ->and($oven->name)->toBe('Oven')
        ->and($oven->lines[0])->toEqual(new KitchenTicketLine(2, 'Margherita', 'Medium', ['Crust: Thin', 'Dips: Garlic'], 'less spicy'))
        ->and(array_map(fn (KitchenTicketLine $line): string => $line->productName, $oven->lines))->toBe(['Margherita', 'Beef Pie'])
        ->and($fryer->name)->toBe('Fryer')
        ->and($fryer->lines)->toHaveCount(1);
});

it('has no phone, no address and no prices', function (): void {
    expect(serialize(KitchenTicket::fromOrder(SampleOrder::placed())))
        ->not->toContain('01712345678')
        ->not->toContain('Road 11')
        ->not->toContain('45000');
});

it('takes a combo apart: every item goes to its own station', function (): void {
    [$oven, $fryer] = KitchenTicket::fromOrder(SampleOrder::withCombo())->stations;

    // 2 combos with 2 pizzas and 1 portion of wings each.
    expect($oven->name)->toBe('Oven')
        ->and($oven->lines)->toEqual([new KitchenTicketLine(4, 'Margherita', 'Large', [], 'no onions', 'Family Combo')])
        ->and($fryer->name)->toBe('Fryer')
        ->and($fryer->lines)->toEqual([new KitchenTicketLine(2, 'Wings', '6 pcs', ['Flavour: Truffle'], 'no onions', 'Family Combo')]);
});

it('has the card of a gift, but not the phone of the recipient', function (): void {
    $ticket = KitchenTicket::fromOrder(SampleOrder::placed(gift: GiftDetails::fromInput('Karim', '01812345678', 'Happy birthday!')));

    expect($ticket->giftFor)->toBe('Karim')
        ->and($ticket->giftMessage)->toBe('Happy birthday!')
        ->and(serialize($ticket))->not->toContain('01812345678')
        ->and(KitchenTicket::fromOrder(SampleOrder::placed())->giftFor)->toBeNull();
});

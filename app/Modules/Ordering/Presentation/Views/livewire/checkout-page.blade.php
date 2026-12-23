{{--
    $orderType: OrderType. $zones, $branches: id => label. $hasBranch: the branch that makes the order is known.
    $times: AvailableTimes or null. $earliest: "Today, 12:20 PM" or null. $days, $slots: value => label.
    $problems: field => message, what stands in the way right now. $cart: CheckoutCart. $totals: OrderTotals.
    $savedAddresses: list of SavedAddress. $canSaveAddress: logged in, and the address book has room.
    $hasZone: a zone is chosen. $canOrder: false while store, cart or minimum stand in the way.
--}}
@use('App\Modules\Ordering\Domain\Enums\OrderType')
@use('App\Modules\Ordering\Domain\Enums\PaymentMethod')
@use('App\Modules\Ordering\Domain\ValueObjects\CustomerDetails')
@use('App\Modules\Ordering\Domain\ValueObjects\FulfilmentDetails')
@use('App\Modules\Ordering\Domain\ValueObjects\GiftDetails')
@use('App\Modules\Ordering\Domain\ValueObjects\RequestedTime')
@use('App\Modules\Ordering\Presentation\Livewire\CheckoutPage')
@php
    $card = 'rounded-card border border-line bg-white p-4 md:p-6';
    $isDelivery = $orderType === OrderType::Delivery;
@endphp
<div>
    @if ($isCartEmpty)
        <x-empty-state title="Your cart is empty" message="Add something delicious from the menu." icon="shopping-bag">
            <x-slot:action>
                <x-link-button :href="route('menu.index')">Browse the menu</x-link-button>
            </x-slot:action>
        </x-empty-state>
    @else
        @isset($problems['store'])
            <x-alert type="warning" class="mb-6">{{ $problems['store'] }}</x-alert>
        @endisset
        <form wire:submit="place" class="grid items-start gap-8 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                <section class="{{ $card }}" aria-labelledby="checkout-contact">
                    <h2 id="checkout-contact" class="font-display text-xl font-bold">Contact</h2>
                    <div class="mt-4 grid gap-4 md:grid-cols-2">
                        <div class="md:col-span-2">
                            <x-form.input name="name" label="Name" wire:model="name" :required="true" maxlength="{{ CustomerDetails::NAME_MAX_LENGTH }}" autocomplete="name" />
                        </div>
                        <x-form.input name="phone" label="Mobile number" type="tel" wire:model="phone" :required="true" autocomplete="tel" help="For example 01712345678. We call you if there is a question." />
                        <x-form.input name="email" label="Email (optional)" type="email" wire:model="email" autocomplete="email" />
                    </div>
                </section>

                @if ($cart->hasGiftBox())
                    <section class="{{ $card }}" aria-labelledby="checkout-gift" wire:key="fields-gift">
                        <h2 id="checkout-gift" class="font-display text-xl font-bold">Gift box</h2>
                        <p class="mt-1 text-sm text-muted">Who is it for? Enter the address of this person below if we deliver it.</p>
                        <div class="mt-4 grid gap-4 md:grid-cols-2">
                            <x-form.input name="recipientName" label="Name of the recipient" wire:model="recipientName" :required="true" maxlength="{{ GiftDetails::NAME_MAX_LENGTH }}" autocomplete="off" />
                            <x-form.input name="recipientPhone" label="Mobile number of the recipient" type="tel" wire:model="recipientPhone" :required="true" autocomplete="off" />
                            <div class="md:col-span-2">
                                <x-form.textarea name="giftMessage" label="Message on the card (optional)" rows="3" wire:model="giftMessage" maxlength="{{ GiftDetails::MESSAGE_MAX_LENGTH }}" />
                            </div>
                        </div>
                    </section>
                @endif

                <section class="{{ $card }}" aria-labelledby="checkout-fulfilment">
                    <h2 id="checkout-fulfilment" class="font-display text-xl font-bold">Delivery or pickup</h2>
                    <div class="mt-4 flex flex-wrap gap-6" role="radiogroup" aria-labelledby="checkout-fulfilment">
                        @foreach (OrderType::cases() as $option)
                            <x-form.radio wire:key="type-{{ $option->value }}" name="type" :value="$option->value" :label="$option->label()" wire:model.live="type" />
                        @endforeach
                    </div>

                    @if ($isDelivery)
                        <div class="mt-4 space-y-4" wire:key="fields-delivery">
                            @if ($zones === [])
                                <x-alert type="warning">We do not deliver at the moment.</x-alert>
                            @else
                                @if ($savedAddresses !== [])
                                    <fieldset class="space-y-3">
                                        <legend class="text-sm font-medium">Deliver to</legend>
                                        @foreach ($savedAddresses as $saved)
                                            <div wire:key="address-{{ $saved->id }}">
                                                <x-form.radio name="addressId" :value="$saved->id" :label="$saved->label" wire:model.live="addressId" />
                                                <p class="ml-6 whitespace-pre-line text-sm text-muted">{{ $saved->address }}</p>
                                            </div>
                                        @endforeach
                                        <x-form.radio wire:key="address-new" name="addressId" :value="CheckoutPage::NEW_ADDRESS" label="Another address" wire:model.live="addressId" />
                                    </fieldset>
                                @endif
                                <div>
                                    <x-form.select name="zoneId" id="zone" label="Delivery zone" :options="$zones" placeholder="Choose your zone" :required="true" wire:model.live="zoneId" />
                                    @isset($problems['delivery_zone_id'])
                                        <p class="mt-1 text-sm font-medium text-amber-800" role="status">{{ $problems['delivery_zone_id'] }}</p>
                                    @endisset
                                </div>
                                @if ($addressId === CheckoutPage::NEW_ADDRESS)
                                    <div class="space-y-3" wire:key="fields-new-address">
                                        <x-form.textarea name="address" label="Address" rows="3" :required="true" wire:model="address" maxlength="{{ FulfilmentDetails::ADDRESS_MAX_LENGTH }}" autocomplete="street-address" help="House, road, floor and flat." />
                                        @if ($canSaveAddress)
                                            <x-form.checkbox name="saveAddress" label="Save this address in my account" wire:model="saveAddress" />
                                        @endif
                                    </div>
                                @else
                                    <x-form.error name="address" />
                                @endif
                            @endif
                        </div>
                    @else
                        <div class="mt-4" wire:key="fields-pickup">
                            @if ($branches === [])
                                <x-alert type="warning">Pickup is not possible at the moment.</x-alert>
                            @else
                                <x-form.select name="locationId" id="branch" label="Pick up at" :options="$branches" placeholder="Choose a branch" :required="true" wire:model.live="locationId" />
                                @isset($problems['location_id'])
                                    <p class="mt-1 text-sm font-medium text-amber-800" role="status">{{ $problems['location_id'] }}</p>
                                @endisset
                            @endif
                        </div>
                    @endif
                </section>

                <section class="{{ $card }}" aria-labelledby="checkout-time">
                    <h2 id="checkout-time" class="font-display text-xl font-bold">Time</h2>
                    @if (! $hasBranch || $times === null)
                        <p class="mt-2 text-sm text-muted">{{ $isDelivery ? 'Choose your delivery zone first.' : 'Choose a branch first.' }}</p>
                    @else
                        @if (! $times->isEmpty())
                            <div class="mt-4 space-y-3" role="radiogroup" aria-labelledby="checkout-time">
                                <div>
                                    <x-form.radio name="when" :value="RequestedTime::ASAP" label="As soon as possible" wire:model.live="when" :disabled="! $times->isAsapPossible" />
                                    <p class="ml-6 text-sm text-muted">
                                        @if ($times->isAsapPossible)
                                            Ready from about {{ $earliest }}
                                        @else
                                            Not possible right now. The first time is about {{ $earliest }}.
                                        @endif
                                    </p>
                                </div>
                                @if ($days !== [])
                                    <x-form.radio name="when" :value="CheckoutPage::LATER" label="At a time I choose" wire:model.live="when" />
                                @endif
                            </div>
                            @if ($when === CheckoutPage::LATER && $days !== [])
                                <div class="mt-4 grid gap-4 md:grid-cols-2" wire:key="fields-later">
                                    <x-form.select name="day" label="Day" :options="$days" wire:model.live="day" />
                                    <div wire:key="slots-{{ $day }}">
                                        <x-form.select name="slot" label="Time" :options="$slots" placeholder="Choose a time" wire:model.live="slot" />
                                    </div>
                                </div>
                            @endif
                        @endif
                        @isset($problems['time'])
                            <p class="mt-3 text-sm font-medium text-amber-800" role="status">{{ $problems['time'] }}</p>
                        @endisset
                        <x-form.error name="when" />
                    @endif
                </section>

                <section class="{{ $card }}" aria-labelledby="checkout-payment">
                    <h2 id="checkout-payment" class="font-display text-xl font-bold">Notes and payment</h2>
                    <div class="mt-4">
                        <x-form.textarea name="notes" label="Notes for your order (optional)" rows="2" wire:model="notes" maxlength="{{ FulfilmentDetails::NOTES_MAX_LENGTH }}" />
                    </div>
                    <div class="mt-4" role="radiogroup" aria-label="Payment">
                        @foreach (PaymentMethod::cases() as $method)
                            <x-form.radio wire:key="payment-{{ $method->value }}" name="paymentMethod" :value="$method->value" :label="$method->label($orderType)" wire:model="paymentMethod" />
                        @endforeach
                    </div>
                </section>
            </div>

            <section class="{{ $card }} lg:sticky lg:top-4" aria-labelledby="checkout-summary">
                <div class="flex items-baseline justify-between gap-4">
                    <h2 id="checkout-summary" class="font-display text-xl font-bold">Your order</h2>
                    <a href="{{ route('cart.show') }}" class="text-sm font-medium text-brand-700 hover:underline">Change</a>
                </div>

                <ul class="mt-4 space-y-3 text-sm">
                    @foreach ($cart->lines as $line)
                        <li wire:key="summary-{{ $loop->index }}">
                            <div class="flex justify-between gap-4">
                                <span class="font-medium">{{ $line->quantity }} × {{ $line->productName }}</span>
                                @if ($line->lineTotal() !== null)
                                    <span class="tabular-nums">@money($line->lineTotal())</span>
                                @endif
                            </div>
                            @if ($line->isCombo())
                                <x-ordering::combo-items :items="array_map(fn ($item) => $item->description(), $line->comboItems)" />
                            @elseif ($line->canBeOrdered())
                                <p class="text-muted">{{ implode(', ', [$line->variantLabel, ...array_map(fn ($option) => $option->name, $line->options)]) }}</p>
                            @else
                                <p class="font-medium text-red-700">{{ $line->problem }}</p>
                            @endif
                        </li>
                    @endforeach
                </ul>

                <div class="mt-4 border-t border-line pt-4" wire:loading.class="opacity-50">
                    <x-ordering::totals :totals="$totals" :is-delivery="$isDelivery" :is-fee-known="$hasZone" />
                </div>

                @foreach (['cart', 'minimum'] as $field)
                    @isset($problems[$field])
                        <x-alert type="warning" class="mt-4" wire:key="problem-{{ $field }}">
                            {{ $problems[$field] }}
                            <a href="{{ $field === 'cart' ? route('cart.show') : route('menu.index') }}" class="font-semibold underline">{{ $field === 'cart' ? 'Open the cart' : 'Browse the menu' }}</a>
                        </x-alert>
                    @endisset
                @endforeach
                <x-form.error name="total" />
                @if ($errors->any() && ! $errors->has('total'))
                    <p class="mt-4 text-sm font-medium text-red-700" role="alert">Your order is not placed yet. Please check the fields with a red message.</p>
                @endif

                <x-button type="submit" size="lg" class="mt-4 w-full" :disabled="! $canOrder" wire:loading.attr="disabled" wire:target="place">
                    <span wire:loading.remove wire:target="place">Place order</span>
                    <span wire:loading wire:target="place">Placing your order…</span>
                </x-button>
            </section>
        </form>
    @endif
</div>

{{--
    $orderType: OrderType. $zones, $branches: id => label. $hasBranch: the branch that makes the order is known.
    $times: AvailableTimes or null. $earliest: "Today, 12:20 PM" or null. $days, $slots: value => label.
    $problems: field => message, what stands in the way right now.
--}}
@use('App\Modules\Ordering\Domain\Enums\OrderType')
@use('App\Modules\Ordering\Domain\Enums\PaymentMethod')
@use('App\Modules\Ordering\Domain\ValueObjects\CustomerDetails')
@use('App\Modules\Ordering\Domain\ValueObjects\FulfilmentDetails')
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
        <div class="grid items-start gap-8 lg:grid-cols-3">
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
                                <div>
                                    <x-form.select name="delivery_zone_id" id="zone" label="Delivery zone" :options="$zones" placeholder="Choose your zone" :required="true" wire:model.live="zoneId" />
                                    @isset($problems['delivery_zone_id'])
                                        <p class="mt-1 text-sm font-medium text-amber-800" role="status">{{ $problems['delivery_zone_id'] }}</p>
                                    @endisset
                                </div>
                                <x-form.textarea name="delivery_address" id="address" label="Address" rows="3" :required="true" wire:model="address" maxlength="{{ FulfilmentDetails::ADDRESS_MAX_LENGTH }}" autocomplete="street-address" help="House, road, floor and flat." />
                            @endif
                        </div>
                    @else
                        <div class="mt-4" wire:key="fields-pickup">
                            @if ($branches === [])
                                <x-alert type="warning">Pickup is not possible at the moment.</x-alert>
                            @else
                                <x-form.select name="location_id" id="branch" label="Pick up at" :options="$branches" placeholder="Choose a branch" :required="true" wire:model.live="locationId" />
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
                        <x-form.error name="time" />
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

            {{-- 12.34 to 12.36 put the summary and the order button here. --}}
            <x-alert type="info">The order summary and the order button are not built yet. They come with the next part of Phase 12.</x-alert>
        </div>
    @endif
</div>

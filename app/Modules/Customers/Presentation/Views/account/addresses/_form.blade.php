{{-- $address: AddressView or null. $zones: id => name. --}}
@use('App\Modules\Customers\Domain\ValueObjects\AddressDetails')
<x-form.input name="label" label="Name of the address" :value="$address?->label" :required="true" maxlength="{{ AddressDetails::LABEL_MAX_LENGTH }}" help="For example Home or Office." />
<x-form.textarea name="address" label="Address" rows="3" :value="$address?->address" :required="true" maxlength="{{ AddressDetails::ADDRESS_MAX_LENGTH }}" autocomplete="street-address" help="House, road, floor and flat." />
<x-form.input name="area" label="Area (optional)" :value="$address?->area" maxlength="{{ AddressDetails::AREA_MAX_LENGTH }}" help="For example Banani or Dhanmondi." />
@if ($zones !== [])
    <x-form.select name="delivery_zone_id" id="delivery_zone_id" label="Delivery zone (optional)" :options="$zones" :value="$address?->zoneId" placeholder="Choose later" help="Decides the delivery fee. You can also choose it when you order." />
@endif
@if ($address?->isDefault)
    <p class="text-sm text-muted">This is your default address. To change that, make another address the default.</p>
@else
    <x-form.checkbox name="is_default" label="Make this my default address" />
@endif
<div class="flex flex-wrap gap-3">
    <x-button type="submit">Save address</x-button>
    <x-link-button :href="route('account.addresses.index')" variant="outline">Cancel</x-link-button>
</div>

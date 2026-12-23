<?php

declare(strict_types=1);

namespace App\Modules\Customers\Presentation\Http\Controllers\Account;

use App\Modules\Customers\Application\DTOs\AddressIdInput;
use App\Modules\Customers\Application\Ports\DeliveryZones;
use App\Modules\Customers\Application\Queries\AddressQuery;
use App\Modules\Customers\Application\UseCases\Addresses\AddAddress;
use App\Modules\Customers\Application\UseCases\Addresses\DeleteAddress;
use App\Modules\Customers\Application\UseCases\Addresses\SetDefaultAddress;
use App\Modules\Customers\Application\UseCases\Addresses\UpdateAddress;
use App\Modules\Customers\Presentation\Http\Requests\AddressRequest;
use App\Modules\Shared\Domain\Exceptions\EntityNotFound;
use App\Modules\Shared\Domain\Exceptions\ValidationFailed;
use App\Modules\Shared\Presentation\Support\ValidationFailedTranslator;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

/**
 * The address book. Everything is asked for the customer who is logged in, so the address of
 * somebody else is a 404, like one that does not exist.
 */
final class AddressController
{
    public function __construct(
        private readonly AddressQuery $addresses,
        private readonly DeliveryZones $zones,
    ) {}

    public function index(): View
    {
        return view('customers::account.addresses.index', ['addresses' => $this->addresses->ofCustomer($this->userId())]);
    }

    public function create(): View
    {
        return view('customers::account.addresses.create', ['zones' => $this->zones->names()]);
    }

    public function store(AddressRequest $request, AddAddress $addAddress): RedirectResponse
    {
        return $this->run(fn () => $addAddress->handle($request->toInput($this->userId(), null)), 'Address saved.');
    }

    public function edit(int $address): View
    {
        return view('customers::account.addresses.edit', [
            'address' => $this->addresses->find($this->userId(), $address) ?? abort(404),
            'zones' => $this->zones->names(),
        ]);
    }

    public function update(int $address, AddressRequest $request, UpdateAddress $updateAddress): RedirectResponse
    {
        return $this->run(fn () => $updateAddress->handle($request->toInput($this->userId(), $address)), 'Address saved.');
    }

    public function makeDefault(int $address, SetDefaultAddress $setDefault): RedirectResponse
    {
        return $this->run(fn () => $setDefault->handle(new AddressIdInput($this->userId(), $address)), 'This is your default address now.');
    }

    public function destroy(int $address, DeleteAddress $deleteAddress): RedirectResponse
    {
        return $this->run(fn () => $deleteAddress->handle(new AddressIdInput($this->userId(), $address)), 'Address deleted.');
    }

    /**
     * @param  Closure(): mixed  $action
     */
    private function run(Closure $action, string $success): RedirectResponse
    {
        try {
            $action();
        } catch (ValidationFailed $failure) {
            throw (new ValidationFailedTranslator)->toValidationException($failure);
        } catch (EntityNotFound) {
            abort(404);
        }

        return redirect()->route('account.addresses.index')->with('success', $success);
    }

    private function userId(): int
    {
        return (int) Auth::id();
    }
}

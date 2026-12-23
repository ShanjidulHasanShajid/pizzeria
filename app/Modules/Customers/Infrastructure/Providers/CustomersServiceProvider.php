<?php

declare(strict_types=1);

namespace App\Modules\Customers\Infrastructure\Providers;

use App\Modules\Customers\Application\Listeners\ForgetAddressesOfDeletedAccount;
use App\Modules\Customers\Application\Ports\DeliveryZones;
use App\Modules\Customers\Application\Queries\AddressQuery;
use App\Modules\Customers\Domain\Repositories\AddressRepository;
use App\Modules\Customers\Infrastructure\Adapters\CheckoutAddressBook;
use App\Modules\Customers\Infrastructure\Adapters\OrderingDeliveryZones;
use App\Modules\Customers\Infrastructure\Persistence\Repositories\EloquentAddressRepository;
use App\Modules\Customers\Infrastructure\Queries\RepositoryAddressQuery;
use App\Modules\Identity\Application\Events\AccountDeleted;
use App\Modules\Ordering\Application\Ports\SavedAddresses;
use App\Modules\Shared\Infrastructure\Providers\ModuleServiceProvider;
use Illuminate\Support\Facades\Event;

final class CustomersServiceProvider extends ModuleServiceProvider
{
    /**
     * Interface => implementation pairs for this module.
     * Laravel registers this array automatically.
     *
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        AddressRepository::class => EloquentAddressRepository::class,
        AddressQuery::class => RepositoryAddressQuery::class,
        DeliveryZones::class => OrderingDeliveryZones::class,
        // A port of Ordering: the checkout asks, this module answers.
        SavedAddresses::class => CheckoutAddressBook::class,
    ];

    public function boot(): void
    {
        parent::boot();

        Event::listen(AccountDeleted::class, ForgetAddressesOfDeletedAccount::class);
    }

    protected function moduleName(): string
    {
        return 'Customers';
    }
}

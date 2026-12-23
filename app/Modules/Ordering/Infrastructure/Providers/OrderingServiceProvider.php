<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Infrastructure\Providers;

use App\Modules\Ordering\Application\Ports\Branches;
use App\Modules\Ordering\Application\Ports\BranchSchedule;
use App\Modules\Ordering\Application\Ports\CartReader;
use App\Modules\Ordering\Application\Ports\CartWriter;
use App\Modules\Ordering\Application\Ports\CustomerProfiles;
use App\Modules\Ordering\Application\Ports\OrderNumberGenerator;
use App\Modules\Ordering\Application\Ports\SettingsReader;
use App\Modules\Ordering\Application\Ports\SoldOutItems;
use App\Modules\Ordering\Application\Ports\UserNames;
use App\Modules\Ordering\Application\Queries\AdminDeliveryZoneQuery;
use App\Modules\Ordering\Application\Queries\AdminOrderQuery;
use App\Modules\Ordering\Application\Queries\CheckoutOptionsQuery;
use App\Modules\Ordering\Application\Queries\CustomerOrderQuery;
use App\Modules\Ordering\Application\Queries\DeliveryZoneUsageQuery;
use App\Modules\Ordering\Application\Queries\OrderTrackingQuery;
use App\Modules\Ordering\Application\Queries\SalesQuery;
use App\Modules\Ordering\Domain\Repositories\DeliveryZoneRepository;
use App\Modules\Ordering\Domain\Repositories\OrderRepository;
use App\Modules\Ordering\Infrastructure\Adapters\CartModuleReader;
use App\Modules\Ordering\Infrastructure\Adapters\CartModuleWriter;
use App\Modules\Ordering\Infrastructure\Adapters\ContentBranches;
use App\Modules\Ordering\Infrastructure\Adapters\ContentBranchSchedule;
use App\Modules\Ordering\Infrastructure\Adapters\ContentSettingsReader;
use App\Modules\Ordering\Infrastructure\Adapters\IdentityCustomerProfiles;
use App\Modules\Ordering\Infrastructure\Adapters\IdentityUserNames;
use App\Modules\Ordering\Infrastructure\Adapters\MenuSoldOutItems;
use App\Modules\Ordering\Infrastructure\Adapters\RandomOrderNumberGenerator;
use App\Modules\Ordering\Infrastructure\Persistence\Repositories\EloquentDeliveryZoneRepository;
use App\Modules\Ordering\Infrastructure\Persistence\Repositories\EloquentOrderRepository;
use App\Modules\Ordering\Infrastructure\Queries\EloquentAdminDeliveryZoneQuery;
use App\Modules\Ordering\Infrastructure\Queries\EloquentAdminOrderQuery;
use App\Modules\Ordering\Infrastructure\Queries\EloquentCheckoutOptionsQuery;
use App\Modules\Ordering\Infrastructure\Queries\EloquentCustomerOrderQuery;
use App\Modules\Ordering\Infrastructure\Queries\EloquentDeliveryZoneUsageQuery;
use App\Modules\Ordering\Infrastructure\Queries\EloquentOrderTrackingQuery;
use App\Modules\Ordering\Infrastructure\Queries\EloquentSalesQuery;
use App\Modules\Shared\Infrastructure\Providers\ModuleServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

final class OrderingServiceProvider extends ModuleServiceProvider
{
    /**
     * Interface => implementation pairs for this module.
     * Laravel registers this array automatically.
     *
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        DeliveryZoneRepository::class => EloquentDeliveryZoneRepository::class,
        AdminDeliveryZoneQuery::class => EloquentAdminDeliveryZoneQuery::class,
        DeliveryZoneUsageQuery::class => EloquentDeliveryZoneUsageQuery::class,
        OrderRepository::class => EloquentOrderRepository::class,
        OrderTrackingQuery::class => EloquentOrderTrackingQuery::class,
        AdminOrderQuery::class => EloquentAdminOrderQuery::class,
        CustomerOrderQuery::class => EloquentCustomerOrderQuery::class,
        SalesQuery::class => EloquentSalesQuery::class,
        CheckoutOptionsQuery::class => EloquentCheckoutOptionsQuery::class,
        OrderNumberGenerator::class => RandomOrderNumberGenerator::class,
        Branches::class => ContentBranches::class,
        BranchSchedule::class => ContentBranchSchedule::class,
        SettingsReader::class => ContentSettingsReader::class,
        CartReader::class => CartModuleReader::class,
        CartWriter::class => CartModuleWriter::class,
        CustomerProfiles::class => IdentityCustomerProfiles::class,
        UserNames::class => IdentityUserNames::class,
        SoldOutItems::class => MenuSoldOutItems::class,
    ];

    public function boot(): void
    {
        parent::boot();

        // Enough for a typing mistake or two, too few to try numbers and phones.
        RateLimiter::for('track-order', fn (Request $request): Limit => Limit::perMinute(10)->by((string) $request->ip()));
    }

    protected function moduleName(): string
    {
        return 'Ordering';
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Infrastructure\Providers;

use App\Modules\Ordering\Application\Ports\Branches;
use App\Modules\Ordering\Application\Ports\BranchSchedule;
use App\Modules\Ordering\Application\Ports\CartReader;
use App\Modules\Ordering\Application\Ports\CustomerProfiles;
use App\Modules\Ordering\Application\Ports\OrderNumberGenerator;
use App\Modules\Ordering\Application\Ports\SettingsReader;
use App\Modules\Ordering\Application\Queries\AdminDeliveryZoneQuery;
use App\Modules\Ordering\Application\Queries\CheckoutOptionsQuery;
use App\Modules\Ordering\Application\Queries\DeliveryZoneUsageQuery;
use App\Modules\Ordering\Application\Queries\OrderTrackingQuery;
use App\Modules\Ordering\Domain\Repositories\DeliveryZoneRepository;
use App\Modules\Ordering\Domain\Repositories\OrderRepository;
use App\Modules\Ordering\Infrastructure\Adapters\CartModuleReader;
use App\Modules\Ordering\Infrastructure\Adapters\ContentBranches;
use App\Modules\Ordering\Infrastructure\Adapters\ContentBranchSchedule;
use App\Modules\Ordering\Infrastructure\Adapters\ContentSettingsReader;
use App\Modules\Ordering\Infrastructure\Adapters\IdentityCustomerProfiles;
use App\Modules\Ordering\Infrastructure\Adapters\RandomOrderNumberGenerator;
use App\Modules\Ordering\Infrastructure\Persistence\Repositories\EloquentDeliveryZoneRepository;
use App\Modules\Ordering\Infrastructure\Persistence\Repositories\EloquentOrderRepository;
use App\Modules\Ordering\Infrastructure\Queries\EloquentAdminDeliveryZoneQuery;
use App\Modules\Ordering\Infrastructure\Queries\EloquentCheckoutOptionsQuery;
use App\Modules\Ordering\Infrastructure\Queries\EloquentDeliveryZoneUsageQuery;
use App\Modules\Ordering\Infrastructure\Queries\EloquentOrderTrackingQuery;
use App\Modules\Shared\Infrastructure\Providers\ModuleServiceProvider;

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
        CheckoutOptionsQuery::class => EloquentCheckoutOptionsQuery::class,
        OrderNumberGenerator::class => RandomOrderNumberGenerator::class,
        Branches::class => ContentBranches::class,
        BranchSchedule::class => ContentBranchSchedule::class,
        SettingsReader::class => ContentSettingsReader::class,
        CartReader::class => CartModuleReader::class,
        CustomerProfiles::class => IdentityCustomerProfiles::class,
    ];

    protected function moduleName(): string
    {
        return 'Ordering';
    }
}

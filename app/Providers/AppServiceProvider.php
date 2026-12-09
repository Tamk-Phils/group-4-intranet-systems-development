<?php

namespace App\Providers;

use App\Models\Announcement;
use App\Models\Department;
use App\Models\Document;
use App\Models\StaffRequest;
use App\Models\StoreItem;
use App\Models\StoreOrder;
use App\Models\User;
use App\Policies\AnnouncementPolicy;
use App\Policies\DepartmentPolicy;
use App\Policies\DocumentPolicy;
use App\Policies\StaffRequestPolicy;
use App\Policies\StoreItemPolicy;
use App\Policies\StoreOrderPolicy;
use App\Policies\UserPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services, Policies, and RBAC Gates.
     */
    public function boot(): void
    {
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Department::class, DepartmentPolicy::class);
        Gate::policy(Announcement::class, AnnouncementPolicy::class);
        Gate::policy(Document::class, DocumentPolicy::class);
        Gate::policy(StaffRequest::class, StaffRequestPolicy::class);
        Gate::policy(StoreItem::class, StoreItemPolicy::class);
        Gate::policy(StoreOrder::class, StoreOrderPolicy::class);

        Gate::define('access-admin-panel', fn (User $user): bool => $user->isAdmin());
        Gate::define('manage-system-settings', fn (User $user): bool => $user->isSuperAdmin());
        Gate::define('manage-admins', fn (User $user): bool => $user->isSuperAdmin());
        Gate::define('view-audit-logs', fn (User $user): bool => $user->isManagerOrAdmin());
        Gate::define('view-system-reports', fn (User $user): bool => $user->isAdmin());
    }
}

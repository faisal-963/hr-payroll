<?php

namespace App\Providers;

use App\Models\Employee;
use App\Models\StaffRequest;
use App\Models\User;
use App\Policies\StaffRequestPolicy;
use App\Support\Settings;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(Settings::class); // one per request, so the settings are read once
    }

    public function boot(): void
    {
        // Outside production, forgetting to eager load a relation is an error instead of a slow page.
        Model::preventLazyLoading(! $this->app->isProduction());

        Gate::define('hr', fn (User $user) => $user->isHr());
        Gate::define('see', fn (User $user, Employee $employee) => $user->isHr() || in_array($employee->id, $user->visibleEmployeeIds(), true));
        Gate::policy(StaffRequest::class, StaffRequestPolicy::class);
    }
}

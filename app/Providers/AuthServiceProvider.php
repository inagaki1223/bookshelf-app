<?php

namespace App\Providers;

use App\Models\ReadingPlan;
use App\Policies\ReadingPlanPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        ReadingPlan::class => ReadingPlanPolicy::class,
    ];

    public function boot(): void
    {
        $this->registerPolicies();
    }
}

<?php

namespace App\Providers;

use App\Models\Reserva;
use App\Models\User;
use App\Policies\ReservaPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        Reserva::class => ReservaPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        $this->registerPolicies();

        Gate::define('equipe-auditorio', function (User $user): bool {
            return $user->hasAnyRole(['equipe-auditorio', 'admin'])
                || $user->can('admin');
        });
    }
}

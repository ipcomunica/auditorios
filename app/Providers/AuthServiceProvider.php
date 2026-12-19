<?php

namespace App\Providers;

use App\Models\User;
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
        // Registraremos ReservaPolicy na Fase 1
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        Gate::define('equipe-auditorio', function (User $user): bool {
            return $user->hasAnyRole(['equipe-auditorio', 'admin'])
                || $user->can('admin');
        });
    }
}

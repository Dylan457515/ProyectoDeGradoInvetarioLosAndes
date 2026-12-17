<?php

namespace App\Providers;

use App\Models\User;
use App\Models\Inventarios;
use App\Models\Productos;
use App\Models\FactoresEstacionales;
use App\Events\CambioEnPanel;
use App\Services\DemandaPredictorService;
use App\Services\Modulos;
use App\Services\CredencialesIntegraciones;
use App\Http\Middleware\ModuloDisponible;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(\App\Services\Marca::class);
        $this->app->scoped(Modulos::class);
        $this->app->scoped(CredencialesIntegraciones::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        \Livewire\Livewire::addPersistentMiddleware([ModuloDisponible::class]);
        if (config('broadcasting.default') === 'reverb') {
            Inventarios::created(fn (Inventarios $movimiento) => event(new CambioEnPanel(
                'stock-cambio', ['control.stock.todo', 'control.stock.'.$movimiento->almacen_id],
            )));
        }

        Gate::define('ver-rendimiento', fn (User $user) => config('pulse.enabled') && $user->activo && $user->isSuperAdmin());
        $this->app->booted(fn () => Gate::define('viewPulse', fn (User $user) => $user->can('ver-rendimiento')));
        foreach ([Productos::class, FactoresEstacionales::class] as $modelo) {
            $modelo::saved(fn ($registro) => $registro->getConnection()->afterCommit(DemandaPredictorService::invalidarCache(...)));
            $modelo::deleted(fn ($registro) => $registro->getConnection()->afterCommit(DemandaPredictorService::invalidarCache(...)));
        }
        Gate::define('administrar-usuarios', fn (User $user) => $user->activo && $user->isSuperAdmin());
        Gate::define('administrar-ajustes', fn (User $user) => $user->activo && $user->isSuperAdmin());
        Gate::define('consultar-auditoria', fn (User $user) => $user->activo &&
            $user->hasRole([User::ROLE_AUDITOR, User::ROLE_GERENTE]));
        Gate::define('gestionar-catalogos', fn (User $user) => $user->activo && $user->hasRole(User::ROLE_GERENTE));
        Gate::define('registrar-ventas', fn (User $user) => $user->activo &&
            $user->hasRole([User::ROLE_VENDEDOR, User::ROLE_GERENTE]));
        Gate::define('modificar-precio-venta', fn (User $user) => $user->activo && $user->hasRole(User::ROLE_GERENTE));
        Gate::define('registrar-compras', fn (User $user) => $user->activo &&
            $user->hasRole([User::ROLE_BODEGUERO, User::ROLE_COMPRADOR, User::ROLE_GERENTE]));
        Gate::define('mover-inventario', fn (User $user) => $user->activo &&
            $user->hasRole([User::ROLE_BODEGUERO, User::ROLE_DESPACHADOR, User::ROLE_GERENTE]));
        Gate::define('consultar-ventas', fn (User $user) =>
            $user->can('registrar-ventas') || $user->can('consultar-auditoria'));
        Gate::define('consultar-compras', fn (User $user) =>
            $user->can('registrar-compras') || $user->can('consultar-auditoria'));
        Gate::define('consultar-transferencias', fn (User $user) =>
            $user->can('mover-inventario') || $user->can('consultar-auditoria'));
        Gate::define('consultar-reposicion', fn (User $user) =>
            $user->can('registrar-compras') || $user->can('mover-inventario'));
        Gate::define('operar-caja', fn (User $user) => $user->activo &&
            $user->hasRole([User::ROLE_VENDEDOR, User::ROLE_GERENTE]));
        Gate::define('usar-api-inventario', fn (User $user) => $user->activo &&
            \App\Services\AccesoUsuarios::correoAdmitido($user->email) &&
            in_array($user->rol, app(CredencialesIntegraciones::class)->enAjustes('inventario')['roles'], true));
        Gate::define('api-registrar-conteos', fn (User $user) => $user->can('usar-api-inventario') &&
            $user->can('mover-inventario') && app(CredencialesIntegraciones::class)->enAjustes('inventario')['conteos']);
        RateLimiter::for('inventario-api', fn (Request $request) =>
            Limit::perMinute(60)->by((string) ($request->user()?->id ?? $request->ip())));
    }
}

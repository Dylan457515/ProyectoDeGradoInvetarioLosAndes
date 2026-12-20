@php
    $modulosMenu = app(\App\Services\Modulos::class);
    $enlaces = [
        [
            'name' => 'Inicio',
            'icon' => 'fa-solid fa-gauge',
            'ruta' => 'admin.dashboard',
            'grupo' => 'inicio',
            'active' => request()->routeIs('admin.dashboard'),
        ],
        [
            'name' => 'Categorías',
            'icon' => 'fa-solid fa-list',
            'ruta' => 'admin.categorias.index',
            'grupo' => 'catalogos',
            'active' => request()->routeIs('admin.categorias.*'),
        ],
        [
            'name' => 'Productos',
            'icon' => 'fa-solid fa-box',
            'ruta' => 'admin.productos.index',
            'grupo' => 'catalogos',
            'active' => request()->routeIs('admin.productos.*'),
        ],
        [
            'name' => 'Stock Actual',
            'icon' => 'fa-solid fa-boxes-stacked',
            'ruta' => 'admin.inventarios.index',
            'grupo' => 'inventario',
            'active' => request()->routeIs('admin.inventarios.index'),
        ],
        [
            'name' => 'Conteo físico',
            'icon' => 'fa-solid fa-clipboard-list',
            'ruta' => 'admin.conteos.index',
            'grupo' => 'inventario',
            'active' => request()->routeIs('admin.conteos.*'),
            'visible' => auth()->user()->can('mover-inventario'),
        ],
        [
            'name' => 'Kárdex',
            'icon' => 'fa-solid fa-book',
            'ruta' => 'admin.inventarios.kardex',
            'grupo' => 'inventario',
            'active' => request()->routeIs('admin.inventarios.kardex'),
        ],
        [
            'name' => 'Reposición',
            'icon' => 'fa-solid fa-boxes-stacked',
            'ruta' => 'admin.reposicion.index',
            'grupo' => 'compras',
            'active' => request()->routeIs('admin.reposicion.*'),
            'visible' => $modulosMenu->visible('inventario') && auth()->user()->can('consultar-reposicion'),
        ],
        [
            'name' => 'Almacenes',
            'icon' => 'fa-solid fa-warehouse',
            'ruta' => 'admin.almacenes.index',
            'grupo' => 'inventario',
            'active' => request()->routeIs('admin.almacenes.*'),
        ],
        [
            'name' => 'Espacio y rotación',
            'icon' => 'fa-solid fa-layer-group',
            'ruta' => 'admin.espacio.index',
            'grupo' => 'inventario',
            'active' => request()->routeIs('admin.espacio.*'),
            'visible' => auth()->user()->can('mover-inventario'),
        ],
        [
            'name' => 'Tipos de documento',
            'icon' => 'fa-solid fa-id-card',
            'ruta' => 'admin.identidades.index',
            'grupo' => 'catalogos',
            'active' => request()->routeIs('admin.identidades.*'),
        ],
        [
            'name' => 'Proveedores',
            'icon' => 'fa-solid fa-truck-field',
            'ruta' => 'admin.proveedores.index',
            'grupo' => 'compras',
            'active' => request()->routeIs('admin.proveedores.*'),
            'visible' => auth()->user()->can('consultar-compras'),
        ],
        [
            'name' => 'Clientes',
            'icon' => 'fa-solid fa-users',
            'ruta' => 'admin.clientes.index',
            'grupo' => 'ventas',
            'active' => request()->routeIs('admin.clientes.*'),
            'visible' => auth()->user()->can('consultar-ventas'),
        ],
        [
            'name' => 'Compras',
            'icon' => 'fa-solid fa-cart-shopping',
            'ruta' => 'admin.compras.index',
            'grupo' => 'compras',
            'active' => request()->routeIs('admin.compras.*') ||
                (request()->routeIs('admin.reversiones.*') && request()->route('tipo') === 'compras'),
            'visible' => auth()->user()->can('consultar-compras'),
        ],
        [
            'name' => 'Órdenes de compra',
            'icon' => 'fa-solid fa-file-invoice',
            'ruta' => 'admin.ordenes.index',
            'grupo' => 'compras',
            'active' => request()->routeIs('admin.ordenes.*'),
            'visible' => auth()->user()->can('registrar-compras'),
        ],
        [
            'name' => 'Ventas',
            'icon' => 'fa-solid fa-cash-register',
            'ruta' => 'admin.ventas.index',
            'grupo' => 'ventas',
            'active' => request()->routeIs('admin.ventas.*') ||
                (request()->routeIs('admin.reversiones.*') && request()->route('tipo') === 'ventas'),
            'visible' => auth()->user()->can('consultar-ventas'),
        ],
        [
            'name' => 'Transferencias',
            'icon' => 'fa-solid fa-truck-ramp-box',
            'ruta' => 'admin.transferencias.index',
            'grupo' => 'inventario',
            'active' => request()->routeIs('admin.transferencias.*'),
            'visible' => auth()->user()->can('consultar-transferencias'),
        ],
        [
            'name' => 'Arqueo y Caja',
            'icon' => 'fa-solid fa-vault',
            'ruta' => 'admin.caja.index',
            'grupo' => 'ventas',
            'active' => request()->routeIs('admin.caja.*'),
            'visible' => auth()->user()->can('operar-caja'),
        ],
        [
            'name' => 'Resumen semanal',
            'icon' => 'fa-solid fa-chart-column',
            'ruta' => 'admin.reportes.semanal',
            'grupo' => 'seguimiento',
            'active' => request()->routeIs('admin.reportes.semanal', 'admin.reportes.semanal.*'),
            'visible' => auth()->user()->can('gestionar-catalogos'),
        ],
        [
            'name' => 'Auditoría',
            'visible' => auth()->user()->can('consultar-auditoria'),
            'icon' => 'fa-solid fa-clipboard-check',
            'ruta' => 'admin.auditoria.index',
            'grupo' => 'seguimiento',
            'active' => request()->routeIs('admin.auditoria.*'),
        ],
        [
            'name' => 'Usuarios',
            'icon' => 'fa-solid fa-user-gear',
            'ruta' => 'admin.usuarios.index',
            'grupo' => 'administracion',
            'active' => request()->routeIs('admin.usuarios.*'),
            'visible' => auth()->user()->can('administrar-usuarios'),
        ],
        [
            'name' => 'Ajustes',
            'icon' => 'fa-solid fa-sliders',
            'ruta' => 'admin.configuracion.index',
            'grupo' => 'administracion',
            'active' => request()->routeIs('admin.configuracion.*'),
            'visible' => auth()->user()->can('administrar-ajustes'),
        ],
    ];
    $grupos = [
        'catalogos' => ['Catálogos', 'fa-solid fa-list'],
        'inventario' => ['Inventario y almacenes', 'fa-solid fa-warehouse'],
        'compras' => ['Compras y reposición', 'fa-solid fa-cart-shopping'],
        'ventas' => ['Ventas y caja', 'fa-solid fa-cash-register'],
        'seguimiento' => ['Seguimiento', 'fa-solid fa-chart-column'],
        'administracion' => ['Administración', 'fa-solid fa-user-gear'],
    ];
    $gruposVisibles = collect($enlaces)->filter(function ($item) use ($modulosMenu) {
        $modulo = $modulosMenu->paraRuta($item['ruta']);

        return ($item['visible'] ?? true) && (!$modulo || $modulosMenu->visible($modulo));
    })->groupBy('grupo');
@endphp

<div data-fondo-menu-panel hidden class="fixed inset-0 z-30 bg-black/40 sm:hidden" aria-hidden="true"></div>
<aside id="logo-sidebar"
    class="menu-lateral-panel fixed top-0 left-0 z-40 w-64 pt-20 transition-transform -translate-x-full border-r sm:translate-x-0"
    aria-label="Menú de módulos">
    <div class="h-full overflow-y-auto overscroll-contain px-3 pb-4">
        @if (!($panelSeguro ?? false) && (auth()->user()->isSuperAdmin() || !auth()->user()->almacen_id))
        <x-selector-sucursal id="sucursal_id_menu" class="panel-lateral-divisor mb-3 grid gap-1 border-b pb-3 sm:hidden" />
        @elseif (!($panelSeguro ?? false))
        <p class="panel-lateral-divisor mb-3 border-b px-2 pb-3 text-xs sm:hidden">Sede asignada: {{ auth()->user()->almacen?->nombre }}</p>
        @endif
        <ul class="space-y-1 font-medium">
            @include('layouts.includes.admin.enlace-modulo', ['item' => $gruposVisibles->get('inicio')->first()])

            @foreach ($grupos as $clave => [$nombre, $icono])
                @continue(!$gruposVisibles->has($clave))
                @php($items = $gruposVisibles->get($clave))
                <li>
                    <details data-menu-grupo="{{ $clave }}" @if ($items->contains('active', true)) open @endif>
                        <summary class="panel-lateral-enlace group flex min-h-11 cursor-pointer list-none items-center gap-2 rounded-lg px-2 py-2 [&::-webkit-details-marker]:hidden">
                            <span class="panel-lateral-icono inline-flex h-6 w-6 shrink-0 items-center justify-center">
                                <i class="{{ $icono }}" aria-hidden="true"></i>
                            </span>
                            <span class="min-w-0 flex-1 text-sm">{{ $nombre }}</span>
                            <x-heroicon-o-chevron-down class="h-4 w-4 shrink-0 transition-transform group-open:rotate-180" aria-hidden="true" />
                        </summary>
                        <ul class="panel-lateral-divisor mb-1 ms-4 space-y-0.5 border-s ps-2">
                            @foreach ($items as $item)
                                @include('layouts.includes.admin.enlace-modulo', ['item' => $item])
                            @endforeach
                        </ul>
                    </details>
                </li>
            @endforeach
        </ul>
    </div>
</aside>

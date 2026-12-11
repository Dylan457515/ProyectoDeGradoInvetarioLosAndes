@php
    $modulosMenu = app(\App\Services\Modulos::class);
    $link = [
        [
            'name' => 'Inicio',
            'icon' => 'fa-solid fa-gauge',
            'ruta' => 'admin.dashboard',
            'active' => request()->routeIs('admin.dashboard'),
        ],
        [
            'name' => 'Categorias',
            'icon' => 'fa-solid fa-list',
            'ruta' => 'admin.categorias.index',
            'active' => request()->routeIs('admin.categorias.*'),
        ],
        [
            'name' => 'Productos',
            'icon' => 'fa-solid fa-box',
            'ruta' => 'admin.productos.index',
            'active' => request()->routeIs('admin.productos.*'),
        ],
        [
            'name' => 'Stock Actual',
            'icon' => 'fa-solid fa-boxes-stacked',
            'ruta' => 'admin.inventarios.index',
            'active' => request()->routeIs('admin.inventarios.index'),
        ],
        [
            'name' => 'Conteo físico',
            'icon' => 'fa-solid fa-clipboard-list',
            'ruta' => 'admin.conteos.index',
            'active' => request()->routeIs('admin.conteos.*'),
            'visible' => auth()->user()->can('mover-inventario'),
        ],
        [
            'name' => 'Kárdex',
            'icon' => 'fa-solid fa-book',
            'ruta' => 'admin.inventarios.kardex',
            'active' => request()->routeIs('admin.inventarios.kardex'),
        ],
        [
            'name' => 'Reposición',
            'icon' => 'fa-solid fa-boxes-stacked',
            'ruta' => 'admin.reposicion.index',
            'active' => request()->routeIs('admin.reposicion.*'),
            'visible' => $modulosMenu->visible('inventario') && auth()->user()->can('consultar-reposicion'),
        ],
        [
            'name' => 'Almacenes',
            'icon' => 'fa-solid fa-warehouse',
            'ruta' => 'admin.almacenes.index',
            'active' => request()->routeIs('admin.almacenes.*'),
        ],
        [
            'name' => 'Identidades',
            'icon' => 'fa-solid fa-id-card',
            'ruta' => 'admin.identidades.index',
            'active' => request()->routeIs('admin.identidades.*'),
        ],
        [
            'name' => 'Proveedores',
            'icon' => 'fa-solid fa-truck-field',
            'ruta' => 'admin.proveedores.index',
            'active' => request()->routeIs('admin.proveedores.*'),
            'visible' => auth()->user()->can('consultar-compras'),
        ],
        [
            'name' => 'Clientes',
            'icon' => 'fa-solid fa-users',
            'ruta' => 'admin.clientes.index',
            'active' => request()->routeIs('admin.clientes.*'),
            'visible' => auth()->user()->can('consultar-ventas'),
        ],
        [
            'name' => 'Compras',
            'icon' => 'fa-solid fa-cart-shopping',
            'ruta' => 'admin.compras.index',
            'active' => request()->routeIs('admin.compras.*'),
            'visible' => auth()->user()->can('consultar-compras'),
        ],
        [
            'name' => 'Órdenes de compra',
            'icon' => 'fa-solid fa-file-invoice',
            'ruta' => 'admin.ordenes.index',
            'active' => request()->routeIs('admin.ordenes.*'),
            'visible' => auth()->user()->can('registrar-compras'),
        ],
        [
            'name' => 'Ventas',
            'icon' => 'fa-solid fa-cash-register',
            'ruta' => 'admin.ventas.index',
            'active' => request()->routeIs('admin.ventas.*'),
            'visible' => auth()->user()->can('consultar-ventas'),
        ],
        [
            'name' => 'Transferencias',
            'icon' => 'fa-solid fa-truck-ramp-box',
            'ruta' => 'admin.transferencias.index',
            'active' => request()->routeIs('admin.transferencias.*'),
            'visible' => auth()->user()->can('consultar-transferencias'),
        ],
        [
            'name' => 'Arqueo y Caja',
            'icon' => 'fa-solid fa-vault',
            'ruta' => 'admin.caja.index',
            'active' => request()->routeIs('admin.caja.*'),
            'visible' => auth()->user()->can('operar-caja'),
        ],
        [
            'name' => 'Resumen semanal',
            'icon' => 'fa-solid fa-chart-column',
            'ruta' => 'admin.reportes.semanal',
            'active' => request()->routeIs('admin.reportes.semanal', 'admin.reportes.semanal.*'),
            'visible' => auth()->user()->can('gestionar-catalogos'),
        ],
        [
            'name' => 'Auditoría',
            'visible' => auth()->user()->can('consultar-auditoria'),
            'icon' => 'fa-solid fa-clipboard-check',
            'ruta' => 'admin.auditoria.index',
            'active' => request()->routeIs('admin.auditoria.*'),
        ],
        [
            'name' => 'Usuarios',
            'icon' => 'fa-solid fa-user-gear',
            'ruta' => 'admin.usuarios.index',
            'active' => request()->routeIs('admin.usuarios.*'),
            'visible' => auth()->user()->can('administrar-usuarios'),
        ],
        [
            'name' => 'Ajustes',
            'icon' => 'fa-solid fa-sliders',
            'ruta' => 'admin.configuracion.index',
            'active' => request()->routeIs('admin.configuracion.*'),
            'visible' => auth()->user()->can('administrar-ajustes'),
        ],
        // [
        //     'header' => 'Administrar Pagina',
        // ],
        // [
        //     'name' => 'Inicio',
        //     'icon' => 'fa-solid fa-gauge',
        //     'href' => route('admin.dashboard'),
        //     'active' => false,
        //     'submenu' => [
        //         [
        //             'name' => 'Products',
        //             'href' => '#',
        //             'active' => false,
        //         ],
        //         [
        //             'name' => 'Billing',
        //             'href' => '#',
        //             'active' => false,
        //         ],
        //         [
        //             'name' => 'Invoice',
        //             'href' => '#',
        //             'active' => false,
        //         ],
        //     ],
        // ],
    ];
@endphp

<div data-fondo-menu-panel hidden class="fixed inset-0 z-30 bg-black/40 sm:hidden" aria-hidden="true"></div>
<aside id="logo-sidebar"
    class="menu-lateral-panel fixed top-0 left-0 z-40 w-64 pt-20 transition-transform -translate-x-full bg-white border-r border-gray-200 sm:translate-x-0 dark:bg-gray-800 dark:border-gray-700"
    aria-label="Menú de módulos">
    <div class="h-full overflow-y-auto overscroll-contain bg-white px-3 pb-4 dark:bg-gray-800">
        @if (!($panelSeguro ?? false) && (auth()->user()->isSuperAdmin() || !auth()->user()->almacen_id))
            <x-selector-sucursal id="sucursal_id_menu" class="mb-3 grid gap-1 border-b border-gray-200 pb-3 md:hidden" />
        @endif
        <ul class="space-y-2 font-medium">
            @foreach ($link as $link)
                @continue(!($link['visible'] ?? true))
                @php($moduloMenu = $modulosMenu->paraRuta($link['ruta'] ?? null))
                @continue($moduloMenu && !$modulosMenu->visible($moduloMenu))
                <li>
                    @isset($link['header'])
                        <div class="px-2 py-2 text-xs font-semibold text-gray-500 uppercase ">
                            {{ $link['header'] }}
                        </div>
                    @else
                        @isset($link['submenu'])
                            <button type="button"
                                class="flex items-center w-full p-2 text-base text-gray-900 transition duration-75 rounded-lg group hover:bg-gray-100 dark:text-white dark:hover:bg-gray-700"
                                aria-controls="dropdown-example" data-collapse-toggle="dropdown-example">
                                <span class="w-6 h-6 inline-flex justify-center items-center text-gray-500">
                                    <i class="{{ $link['icon'] }} "></i>
                                </span>
                                <span class="flex-1 ms-3 text-left rtl:text-right whitespace-nowrap">{{ $link['name'] }}</span>
                                <svg class="w-3 h-3" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none"
                                    viewBox="0 0 10 6">
                                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="m1 1 4 4 4-4" />
                                </svg>
                            </button>
                            <ul id="dropdown-example" class="hidden py-2 space-y-2">

                                @foreach ($link['submenu'] as $item)
                                    <li>
                                        <a href="{{ $item['href'] }}"
                                            class="flex items-center w-full p-2 text-gray-900 transition duration-75 rounded-lg pl-11 group hover:bg-gray-100 dark:text-white dark:hover:bg-gray-700">{{ $item['name'] }}</a>
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <a href="{{ route($link['ruta']) }}" @if ($link['active']) aria-current="page" @endif
                                class="flex items-center p-2 text-gray-900 rounded-lg dark:text-white hover:bg-gray-100 dark:hover:bg-gray-700 group {{ $link['active'] ? 'bg-gray-100' : '' }}">
                                <span class="w-6 h-6 inline-flex justify-center items-center text-gray-500">
                                    <i class="{{ $link['icon'] }} "></i>
                                </span>
                                <span class="ms-3">{{ $link['name'] }}</span>

                            </a>
                        @endisset
                    @endisset

                </li>
            @endforeach

        </ul>
    </div>
</aside>

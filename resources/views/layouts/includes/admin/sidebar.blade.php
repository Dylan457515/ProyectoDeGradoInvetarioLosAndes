@php
    $link = [
        [
            'name' => 'Dashboard',
            'icon' => 'fa-solid fa-gauge',
            'href' => route('admin.dashboard'),
            'active' => request()->routeIs('admin.dashboard'),
        ],
        [
            'name' => 'Categorias',
            'icon' => 'fa-solid fa-list',
            'href' => route('admin.categorias.index'),
            'active' => request()->routeIs('admin.categorias.*'),
        ],
        [
            'name' => 'Productos',
            'icon' => 'fa-solid fa-box',
            'href' => route('admin.productos.index'),
            'active' => request()->routeIs('admin.productos.*'),
        ],
        [
            'name' => 'Stock Actual',
            'icon' => 'fa-solid fa-boxes-stacked',
            'href' => route('admin.inventarios.index'),
            'active' => request()->routeIs('admin.inventarios.*'),
        ],
        [
            'name' => 'Almacenes',
            'icon' => 'fa-solid fa-warehouse',
            'href' => route('admin.almacenes.index'),
            'active' => request()->routeIs('admin.almacenes.*'),
        ],
        [
            'name' => 'Identidades',
            'icon' => 'fa-solid fa-id-card',
            'href' => route('admin.identidades.index'),
            'active' => request()->routeIs('admin.identidades.*'),
        ],
        [
            'name' => 'Proveedores',
            'icon' => 'fa-solid fa-truck-field',
            'href' => route('admin.proveedores.index'),
            'active' => request()->routeIs('admin.proveedores.*'),
        ],
        [
            'name' => 'Clientes',
            'icon' => 'fa-solid fa-users',
            'href' => route('admin.clientes.index'),
            'active' => request()->routeIs('admin.clientes.*'),
        ],
        [
            'name' => 'Compras',
            'icon' => 'fa-solid fa-cart-shopping',
            'href' => route('admin.compras.index'),
            'active' => request()->routeIs('admin.compras.*'),
        ],
        [
            'name' => 'Ventas',
            'icon' => 'fa-solid fa-cash-register',
            'href' => route('admin.ventas.index'),
            'active' => request()->routeIs('admin.ventas.*'),
        ],
        [
            'name' => 'Transferencias',
            'icon' => 'fa-solid fa-truck-ramp-box',
            'href' => route('admin.transferencias.index'),
            'active' => request()->routeIs('admin.transferencias.*'),
        ],
        [
            'name' => 'Arqueo y Caja',
            'icon' => 'fa-solid fa-vault',
            'href' => route('admin.caja.index'),
            'active' => request()->routeIs('admin.caja.*'),
        ],
        [
            'name' => 'Auditoría Dual',
            'icon' => 'fa-solid fa-clipboard-check',
            'href' => route('admin.auditoria.index'),
            'active' => request()->routeIs('admin.auditoria.*'),
        ],
        [
            'name' => 'Ajustes Zero-Code',
            'icon' => 'fa-solid fa-sliders',
            'href' => route('admin.configuracion.index'),
            'active' => request()->routeIs('admin.configuracion.*'),
        ],
        // [
        //     'header' => 'Administrar Pagina',
        // ],
        // [
        //     'name' => 'Dashboard',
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

<aside id="logo-sidebar"
    class="fixed top-0 left-0 z-40 w-64 h-screen pt-20 transition-transform -translate-x-full bg-white border-r border-gray-200 sm:translate-x-0 dark:bg-gray-800 dark:border-gray-700"
    aria-label="Sidebar">
    <div class="h-full px-3 pb-4 overflow-y-auto bg-white dark:bg-gray-800">
        <ul class="space-y-2 font-medium">
            @foreach ($link as $link)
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
                            <a href="{{ $link['href'] }}"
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

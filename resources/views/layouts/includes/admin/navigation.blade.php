@php
    $panelSeguro = $panelSeguro ?? false;
@endphp
<nav class="fixed top-0 z-50 w-full bg-white border-b border-gray-200 dark:bg-gray-800 dark:border-gray-700">
    <div class="px-3 py-3 lg:px-5 lg:pl-3">
        <div class="flex items-center justify-between">
            <div class="flex min-w-0 items-center justify-start rtl:justify-end">
                <button @if ($panelSeguro) data-menu-seguro aria-expanded="false" @else data-drawer-target="logo-sidebar" data-drawer-toggle="logo-sidebar" @endif aria-controls="logo-sidebar"
                    type="button"
                    class="inline-flex items-center p-2 text-sm text-gray-500 rounded-lg sm:hidden hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-gray-200 dark:text-gray-400 dark:hover:bg-gray-700 dark:focus:ring-gray-600">
                    <span class="sr-only">Menú principal</span>
                    <svg class="w-6 h-6" aria-hidden="true" fill="currentColor" viewBox="0 0 20 20"
                        xmlns="http://www.w3.org/2000/svg">
                        <path clip-rule="evenodd" fill-rule="evenodd"
                            d="M2 4.75A.75.75 0 012.75 4h14.5a.75.75 0 010 1.5H2.75A.75.75 0 012 4.75zm0 10.5a.75.75 0 01.75-.75h7.5a.75.75 0 010 1.5h-7.5a.75.75 0 01-.75-.75zM2 10a.75.75 0 01.75-.75h14.5a.75.75 0 010 1.5H2.75A.75.75 0 012 10z">
                        </path>
                    </svg>
                </button>
                @php
                    $marcaPanel = app(\App\Services\Marca::class);
                @endphp
                <a href="{{ route('admin.dashboard') }}" class="flex min-w-0 items-center gap-2 ms-2 md:me-12">
                    @if($marcaPanel->visible('panel'))
                        <img src="{{ route('marca.logo') }}" alt="" width="36" height="36" class="h-9 w-9 rounded-lg bg-white">
                    @endif
                    <span
                        class="truncate self-center text-lg sm:text-xl font-bold text-gray-800 dark:text-white">
                        {{ $marcaPanel->datos()['nombre'] }}
                    </span>
                </a>
            </div>
            @if ($panelSeguro)
                <div class="flex shrink-0 items-center gap-3 text-sm font-medium">
                    <a class="text-slate-700 hover:underline" href="{{ route('profile.show') }}">Mi perfil</a>
                    <form method="post" action="{{ route('logout') }}">
                        @csrf
                        <button class="text-slate-700 hover:underline">Cerrar sesión</button>
                    </form>
                </div>
            @else
            <!-- Selector de Contexto Multi-Sucursal -->
            @php
                $sucursalesDisponibles = \App\Models\Almacenes::all();
                $sucursalActivaId = session('sucursal_activa_id');
            @endphp

            @if(Auth::user()->isSuperAdmin() || !Auth::user()->almacen_id)
                <div class="hidden md:flex items-center">
                    <form action="{{ route('admin.sucursal.cambiar') }}" method="POST" id="form-cambio-sucursal" class="flex items-center gap-2">
                        @csrf
                        <label for="sucursal_id_nav" class="text-xs font-semibold text-gray-500 uppercase tracking-wider flex items-center gap-1">
                            <i class="fa-solid fa-store text-blue-600"></i> Sede:
                        </label>
                        <select id="sucursal_id_nav" name="sucursal_id" onchange="document.getElementById('form-cambio-sucursal').submit();"
                            class="text-xs font-medium border-gray-300 rounded-md shadow-sm bg-gray-50 focus:border-blue-500 focus:ring-blue-500 py-1 px-2 text-gray-700 cursor-pointer">
                            <option value="" {{ empty($sucursalActivaId) ? 'selected' : '' }}>
                                [ Vista Global Consolidada ]
                            </option>
                            @foreach($sucursalesDisponibles as $suc)
                                <option value="{{ $suc->id }}" {{ $sucursalActivaId == $suc->id ? 'selected' : '' }}>
                                    {{ $suc->nombre }}
                                </option>
                            @endforeach
                        </select>
                    </form>
                </div>
            @endif

            <div class="flex shrink-0 items-center gap-2 sm:gap-3">
                @if (app(\App\Services\Modulos::class)->visible('avisos'))
                    <livewire:admin.campana-avisos />
                @endif

                <!-- Información de Rol y Sucursal -->
                <div class="hidden sm:flex flex-col text-right">
                    <span class="text-xs font-bold text-gray-800 dark:text-gray-100">{{ Auth::user()->name }}</span>
                    <span class="text-[10px] font-semibold text-blue-700 bg-blue-50 px-2 py-0.5 rounded-full inline-block border border-blue-200">
                        {{ Auth::user()->nombre_rol }}
                        @if(Auth::user()->almacen)
                            &bull; {{ Auth::user()->almacen->nombre }}
                        @endif
                    </span>
                </div>

                <div class="ms-1 relative">
                    <x-dropdown align="right" width="48">
                        <x-slot name="trigger">
                            @if (Laravel\Jetstream\Jetstream::managesProfilePhotos())
                                <button
                                    class="flex text-sm border-2 border-transparent rounded-full focus:outline-none focus:border-gray-300 transition">
                                    <img class="size-8 rounded-full object-cover"
                                        src="{{ Auth::user()->profile_photo_url }}" alt="{{ Auth::user()->name }}" />
                                </button>
                            @else
                                <span class="inline-flex rounded-md">
                                    <button type="button"
                                        class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-gray-500 bg-white hover:text-gray-700 focus:outline-none focus:bg-gray-50 active:bg-gray-50 transition ease-in-out duration-150">
                                        <i class="fa-solid fa-user-circle fa-lg me-2 text-gray-400"></i>
                                        <svg class="ms-1 -me-0.5 size-4" xmlns="http://www.w3.org/2000/svg"
                                            fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                                        </svg>
                                    </button>
                                </span>
                            @endif
                        </x-slot>

                        <x-slot name="content">
                            <!-- Administrar Cuenta -->
                            <div class="block px-4 py-2 text-xs text-gray-400">
                                Cuenta de Usuario
                            </div>

                            <x-dropdown-link href="{{ route('profile.show') }}">
                                <i class="fa-solid fa-user me-2"></i> Mi Perfil
                            </x-dropdown-link>
                            @if (app(\App\Services\Modulos::class)->visible('integraciones') && auth()->user()->can('usar-api-inventario'))
                                <x-dropdown-link href="{{ route('admin.integraciones.index') }}">Integraciones API</x-dropdown-link>
                            @endif
                            @if (app(\App\Services\Modulos::class)->visible('rendimiento') && config('pulse.enabled') && auth()->user()->can('viewPulse'))
                                <x-dropdown-link href="{{ url('/'.config('pulse.path', 'pulse')) }}">Rendimiento</x-dropdown-link>
                            @endif

                            <div class="border-t border-gray-200"></div>

                            <!-- Cerrar Sesión -->
                            <form method="POST" action="{{ route('logout') }}" x-data>
                                @csrf

                                <x-dropdown-link href="{{ route('logout') }}" @click.prevent="$root.submit();">
                                    <i class="fa-solid fa-right-from-bracket me-2 text-red-500"></i> Cerrar Sesión
                                </x-dropdown-link>
                            </form>
                        </x-slot>
                    </x-dropdown>
                </div>
            </div>
            @endif
        </div>
    </div>
</nav>

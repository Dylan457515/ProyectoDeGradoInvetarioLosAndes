<nav class="fixed top-0 z-50 w-full bg-white border-b border-gray-200 dark:bg-gray-800 dark:border-gray-700">
    <div class="px-3 py-3 lg:px-5 lg:pl-3">
        <div class="flex items-center justify-between">
            <div class="flex items-center justify-start rtl:justify-end">
                <button data-drawer-target="logo-sidebar" data-drawer-toggle="logo-sidebar" aria-controls="logo-sidebar"
                    type="button"
                    class="inline-flex items-center p-2 text-sm text-gray-500 rounded-lg sm:hidden hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-gray-200 dark:text-gray-400 dark:hover:bg-gray-700 dark:focus:ring-gray-600">
                    <span class="sr-only">Open sidebar</span>
                    <svg class="w-6 h-6" aria-hidden="true" fill="currentColor" viewBox="0 0 20 20"
                        xmlns="http://www.w3.org/2000/svg">
                        <path clip-rule="evenodd" fill-rule="evenodd"
                            d="M2 4.75A.75.75 0 012.75 4h14.5a.75.75 0 010 1.5H2.75A.75.75 0 012 4.75zm0 10.5a.75.75 0 01.75-.75h7.5a.75.75 0 010 1.5h-7.5a.75.75 0 01-.75-.75zM2 10a.75.75 0 01.75-.75h14.5a.75.75 0 010 1.5H2.75A.75.75 0 012 10z">
                        </path>
                    </svg>
                </button>
                <a href="{{ route('admin.dashboard') }}" class="flex ms-2 md:me-24">
                    <div class="p-1 bg-blue-600 rounded-lg text-white me-3">
                        <i class="fa-solid {{ \App\Models\ConfiguracionesSistema::obtener('empresa.icono_clase', 'fa-cube') }} fa-lg"></i>
                    </div>
                    <span
                        class="self-center text-lg sm:text-xl font-bold whitespace-nowrap text-gray-800 dark:text-white">
                        {{ \App\Models\ConfiguracionesSistema::obtener('empresa.nombre_sistema', 'Control') }}
                    </span>
                </a>
            </div>
            <!-- Selector de Contexto Multi-Sucursal -->
            @php
                $sucursalesDisponibles = \App\Models\Almacenes::all();
                $sucursalActivaId = session('sucursal_activa_id');
                $totalAlertas = \App\Models\Notificaciones::where('leido', false)->count();
                $alertasRecientes = \App\Models\Notificaciones::where('leido', false)->latest()->take(5)->get();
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

            <div class="flex items-center gap-3">
                <!-- Campana de Notificaciones de Stock -->
                <div class="relative" x-data="{ open: false }">
                    <button @click="open = !open" type="button" class="relative p-2 text-gray-500 hover:text-gray-700 hover:bg-gray-100 rounded-full focus:outline-none">
                        <i class="fa-solid fa-bell fa-lg"></i>
                        @if($totalAlertas > 0)
                            <span class="absolute top-1 right-1 flex h-4 w-4 items-center justify-center rounded-full bg-red-600 text-[10px] font-bold text-white">
                                {{ $totalAlertas }}
                            </span>
                        @endif
                    </button>

                    <div x-show="open" @click.outside="open = false" x-cloak
                        class="absolute right-0 mt-2 w-80 bg-white rounded-lg shadow-lg border border-gray-200 z-50 overflow-hidden">
                        <div class="p-3 bg-gray-50 border-b border-gray-100 flex items-center justify-between">
                            <span class="text-xs font-bold text-gray-700 uppercase">Alertas de Inventario</span>
                            <span class="text-[10px] bg-blue-100 text-blue-800 font-bold px-2 py-0.5 rounded-full">
                                {{ $totalAlertas }} activas
                            </span>
                        </div>
                        <div class="max-h-64 overflow-y-auto divide-y divide-gray-100">
                            @forelse($alertasRecientes as $alerta)
                                <div class="p-3 hover:bg-gray-50 transition">
                                    <div class="flex items-center gap-2 mb-1">
                                        @if($alerta->nivel_criticidad === 'critico')
                                            <span class="h-2 w-2 rounded-full bg-red-500"></span>
                                        @elseif($alerta->nivel_criticidad === 'advertencia')
                                            <span class="h-2 w-2 rounded-full bg-yellow-500"></span>
                                        @else
                                            <span class="h-2 w-2 rounded-full bg-blue-500"></span>
                                        @endif
                                        <p class="text-xs font-bold text-gray-800">{{ $alerta->titulo }}</p>
                                    </div>
                                    <p class="text-[11px] text-gray-600">{{ $alerta->mensaje }}</p>
                                    <p class="text-[9px] text-gray-400 mt-1">{{ $alerta->created_at->diffForHumans() }}</p>
                                </div>
                            @empty
                                <div class="p-4 text-center text-xs text-gray-400 italic">
                                    Sin alertas pendientes
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>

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
        </div>
    </div>
</nav>

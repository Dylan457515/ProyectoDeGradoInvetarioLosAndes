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
            @unless ($panelSeguro)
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

            @endunless

            <div class="flex shrink-0 items-center gap-2 sm:gap-3">
                @if (app(\App\Services\Modulos::class)->visible('avisos'))
                    @if ($panelSeguro)
                        <x-campana-avisos-segura />
                    @else
                        <livewire:admin.campana-avisos />
                    @endif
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

                <x-menu-cuenta-panel />
            </div>
        </div>
    </div>
</nav>

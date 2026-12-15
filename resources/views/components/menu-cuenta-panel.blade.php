@php
    $usuarioMenu = auth()->user();
    $modulosMenuCuenta = app(\App\Services\Modulos::class);
@endphp

<details data-menu-cuenta class="relative ms-1">
    <summary class="panel-superior-control flex size-9 cursor-pointer list-none items-center justify-center rounded-full border-2 border-transparent hover:border-current focus-visible:outline-2 focus-visible:outline-current [&::-webkit-details-marker]:hidden">
        <span class="sr-only">Menú de cuenta de {{ $usuarioMenu->name }}</span>
        @if (Laravel\Jetstream\Jetstream::managesProfilePhotos())
            <img src="{{ $usuarioMenu->profile_photo_url }}" alt="" width="32" height="32" class="size-8 rounded-full object-cover">
        @else
            <i class="fa-solid fa-user-circle text-xl" aria-hidden="true"></i>
        @endif
    </summary>

    <div class="absolute end-0 z-50 mt-2 w-48 rounded-md bg-white py-1 shadow-lg ring-1 ring-black/10">
        <p class="px-4 py-2 text-xs font-medium text-slate-500">Cuenta de usuario</p>
        <x-dropdown-link href="{{ route('profile.show') }}">
            <i class="fa-solid fa-user me-2" aria-hidden="true"></i> Mi perfil
        </x-dropdown-link>
        @if ($modulosMenuCuenta->visible('integraciones') && $usuarioMenu->can('usar-api-inventario'))
            <x-dropdown-link href="{{ route('admin.integraciones.index') }}">Integraciones API</x-dropdown-link>
        @endif
        @if ($modulosMenuCuenta->visible('rendimiento') && config('pulse.enabled') && $usuarioMenu->can('viewPulse'))
            <x-dropdown-link href="{{ url('/'.config('pulse.path', 'pulse')) }}">Rendimiento</x-dropdown-link>
        @endif
        <form method="post" action="{{ route('logout') }}" class="border-t border-slate-200">
            @csrf
            <button type="submit" class="block w-full px-4 py-2 text-start text-sm leading-5 text-slate-700 hover:bg-slate-100 focus:bg-slate-100">
                <i class="fa-solid fa-right-from-bracket me-2 text-red-600" aria-hidden="true"></i> Cerrar sesión
            </button>
        </form>
    </div>
</details>

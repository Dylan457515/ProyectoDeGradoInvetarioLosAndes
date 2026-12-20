@props([
    'tittle' => config('app.name', 'Laravel'),
    'breadcrumbs' => [],
])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ \Illuminate\Support\Str::before($tittle, ' | ') }} | {{ app(\App\Services\Marca::class)->datos()['nombre'] }}</title>
    <x-favicon />

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />



    {{-- wireui --}}

    <wireui:scripts />

    <!-- Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>{!! \App\Services\AparienciaPanel::css(app(\App\Services\Marca::class)->datos()) !!}</style>

    <!-- Styles -->
    @livewireStyles

    @stack('css')
</head>

<body class="panel-tema font-sans antialiased bg-gray-50 overflow-x-hidden min-h-screen"
    @if (config('broadcasting.default') === 'reverb' && !request()->attributes->get('control.acceso_local_demostracion'))
        data-reverb-key="{{ config('broadcasting.connections.reverb.key') }}"
        data-reverb-presencia
            @if (app(\App\Services\Modulos::class)->visible('avisos'))
                data-reverb-usuario="{{ auth()->id() }}"
            @endif
        @if (request()->routeIs('admin.inventarios.index'))
            data-reverb-stock="{{ auth()->user()->limiteAlmacen() ?? session('sucursal_activa_id') ?? 'todo' }}"
        @endif
    @endif>


    @include('layouts.includes.admin.navigation')
    @include('layouts.includes.admin.sidebar')



    <div class="p-3 sm:p-5 sm:ml-64 min-w-0 max-w-full overflow-x-hidden min-h-screen">

        <div class="mt-14 mb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">

            @include('layouts.includes.admin.breadcrumb')

            @isset($action)
                <div class="flex-shrink-0">
                    {{ $action }}
                </div>
            @endisset
        </div>

        @if (request()->attributes->get('control.acceso_local_demostracion') && request()->routeIs('admin.dashboard'))
            <div class="mb-5 flex flex-wrap items-center gap-x-4 gap-y-2 rounded-lg border border-blue-200 bg-blue-50 p-3 text-sm text-blue-950">
                <span>Puedes usar el panel local y completar el cambio de correo cuando tengas tu Gmail.</span>
                <a data-confirmacion-sensible href="{{ route('admin.usuarios.edit', auth()->user()) }}" class="font-semibold underline">Configurar mi Gmail</a>
                <form method="post" action="{{ route('logout') }}">
                    @csrf
                    <button class="font-semibold underline">Cerrar sesión</button>
                </form>
            </div>
        @endif

        <main class="w-full max-w-full min-w-0">
            @session('aviso_acceso')
                <p role="status" class="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-950">{{ $value }}</p>
            @endsession
            {{ $slot }}
        </main>

    </div>


    @stack('modals')
    <x-confirmacion-contrasena id="confirmar-accion-panel" :accion="route('password.confirm.store', absolute: false)"
        descripcion="Escribe tu contraseña de Control para continuar con esta acción." integrada />
    <x-confirmacion-operacion />

    @livewireScripts


    @if (session('swal'))
        <script>
            document.addEventListener('DOMContentLoaded', () => window.Swal.fire(@json(session('swal'))));
        </script>
    @endif

    @stack('js')


</body>

</html>

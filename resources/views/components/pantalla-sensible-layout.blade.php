@props(['titulo', 'ajustes' => false, 'inicio' => true])

@php
    $marca = app(\App\Services\Marca::class);
    $identidad = $marca->datos();
@endphp

<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $titulo }} | {{ $identidad['nombre'] }}</title>
    <x-favicon />
    <link rel="stylesheet" href="{{ \Illuminate\Support\Facades\Vite::asset('resources/css/app.css') }}">
    @if ($inicio)<link rel="stylesheet" href="{{ route('admin.apariencia.estilos', absolute: false) }}">@endif
</head>
<body @class(['min-h-screen bg-gray-50 font-sans text-slate-900 antialiased', 'panel-tema' => $inicio])>
    @if ($inicio)
        @include('layouts.includes.admin.navigation', ['panelSeguro' => true])
        @include('layouts.includes.admin.sidebar', ['panelSeguro' => true])
    @endif

    <main @class(['min-w-0 p-3 sm:p-5', 'mt-14 sm:ml-64' => $inicio])>
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            @include('layouts.includes.admin.breadcrumb', [
                'breadcrumbs' => $ajustes ? [['name' => 'Ajustes', 'href' => route('admin.configuracion.index')], ['name' => $titulo]] : [['name' => $titulo]],
            ])
            @if ($inicio && !$ajustes)
                <a class="ajustes-boton" href="{{ route('admin.dashboard') }}">Volver al inicio</a>
            @endif
        </div>
        <h1 class="sr-only">{{ $titulo }}</h1>
        @if ($ajustes)
            <x-ajustes-marco>{{ $slot }}</x-ajustes-marco>
        @else
            {{ $slot }}
        @endif
    </main>
</body>
</html>

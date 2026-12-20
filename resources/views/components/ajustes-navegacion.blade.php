@php
    $paginaGeneral = request()->routeIs('admin.configuracion.index');
    $grupos = [
        'General' => [
            ['identidad', 'Identidad', 'identification'],
            ['marca', 'Logo', 'photo'],
            ['apariencia', 'Apariencia', 'paint-brush'],
        ],
        'Operación' => [['operacion', 'Operación e impresión', 'printer']],
        'Administración' => [
            ['modulos', 'Módulos', 'squares-2x2'],
            ['seguridad', 'Seguridad', 'shield-check'],
            ['bases-de-datos', 'Base de datos', 'circle-stack'],
        ],
        'Integraciones' => [
            ['credenciales', 'Claves API y permisos', 'key'],
            ['correo', 'Correo saliente', 'envelope'],
        ],
    ];
    if (app(\App\Services\Modulos::class)->visible('pronostico')) {
        $grupos['Operación'][] = ['estacionalidad', 'Estacionalidad', 'chart-bar'];
    }
    $paginas = [
        'modulos' => 'admin.configuracion.modulos.index',
        'credenciales' => 'admin.configuracion.credenciales.index',
        'correo' => 'admin.configuracion.correo.index',
    ];
    $grupoActual = collect($grupos)->flatten(1)->first(fn ($seccion) => isset($paginas[$seccion[0]]) && request()->routeIs($paginas[$seccion[0]]));
@endphp

<div class="min-w-0">
    <details class="rounded-xl border border-slate-200 bg-white lg:hidden" data-ajustes-menu>
        <summary class="flex cursor-pointer list-none items-center justify-between gap-2 rounded-xl px-4 py-3 text-sm font-semibold text-slate-900">
            <span>Secciones<span class="font-normal text-slate-600" data-ajustes-actual> · {{ $grupoActual[1] ?? 'Identidad' }}</span></span>
            <x-heroicon-o-chevron-down class="h-4 w-4" aria-hidden="true" />
        </summary>
        <div class="border-t border-slate-100 p-2">
            @include('components.ajustes-enlaces')
        </div>
    </details>
    <div class="hidden rounded-xl border border-slate-200 bg-white p-2 lg:block">
        @include('components.ajustes-enlaces')
    </div>
</div>

@php
    $paginaGeneral = request()->routeIs('admin.configuracion.index');
    $secciones = [
        ['identidad', 'Identidad', 'identification'],
        ['marca', 'Logo', 'photo'],
        ['operacion', 'Operación e impresión', 'printer'],
        ['apariencia', 'Apariencia', 'paint-brush'],
    ];
    if (app(\App\Services\Modulos::class)->visible('pronostico')) {
        $secciones[] = ['estacionalidad', 'Estacionalidad', 'chart-bar'];
    }
    if (auth()->user()->can('administrar-ajustes')) {
        $secciones[] = [null, 'Módulos', 'squares-2x2'];
        $secciones[] = ['bases-de-datos', 'Base de datos', 'circle-stack'];
        $secciones[] = ['seguridad', 'Seguridad', 'shield-check'];
        $secciones[] = ['credenciales', 'Claves API y permisos', 'key'];
        $secciones[] = ['correo', 'Correo saliente', 'envelope'];
    }
    $paginas = ['' => 'admin.configuracion.modulos.index', 'credenciales' => 'admin.configuracion.credenciales.index', 'correo' => 'admin.configuracion.correo.index'];
@endphp

<nav class="ajustes-navegacion mb-5" aria-label="Secciones de ajustes">
    @foreach ($secciones as [$seccion, $titulo, $icono])
        @php($ruta = $paginas[$seccion ?? ''] ?? null)
        <a class="ajustes-boton ajustes-boton--navegacion"
            href="{{ $ruta ? route($ruta) : ($paginaGeneral ? '' : route('admin.configuracion.index')).'#'.$seccion }}"
            @if (in_array($seccion, ['credenciales', 'correo'], true)) data-confirmacion-sensible @endif
            @if ($paginaGeneral && !$ruta) data-ajustes-seccion="{{ $seccion }}" @endif
            @if ($paginaGeneral && $seccion === 'identidad') aria-current="location"
            @elseif ($ruta && request()->routeIs($ruta)) aria-current="page" @endif>
            @svg('heroicon-o-'.$icono, 'ajustes-icono', ['aria-hidden' => 'true'])
            <span>{{ $titulo }}</span>
        </a>
    @endforeach
</nav>

@if ($paginaGeneral)
    @push('js')
        <script>
            (() => {
                const enlaces = [...document.querySelectorAll('[data-ajustes-seccion]')];
                const identificarSeccion = () => {
                    const activo = enlaces.find(enlace => enlace.hash === location.hash) ?? enlaces[0];
                    for (const enlace of enlaces) {
                        if (enlace === activo) {
                            enlace.setAttribute('aria-current', 'location');
                        } else {
                            enlace.removeAttribute('aria-current');
                        }
                    }
                };
                identificarSeccion();
                window.addEventListener('hashchange', identificarSeccion);
            })();
        </script>
    @endpush
@endif

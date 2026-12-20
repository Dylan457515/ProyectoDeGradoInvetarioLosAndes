<nav aria-label="Secciones de ajustes" class="space-y-3">
    @foreach ($grupos as $grupo => $secciones)
        <div @class(['px-1 pt-1', 'border-t border-slate-100 pt-3' => !$loop->first])>
            <p class="mb-1 px-2 text-xs font-semibold uppercase tracking-wide text-slate-600">{{ $grupo }}</p>
            <ul class="space-y-0.5">
                @foreach ($secciones as [$seccion, $titulo, $icono])
                    @php($ruta = $paginas[$seccion] ?? null)
                    <li>
                        <a class="flex min-h-10 items-center gap-2 rounded-md px-2 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-blue-700 [&[aria-current]]:bg-blue-50 [&[aria-current]]:font-semibold [&[aria-current]]:text-blue-800"
                            href="{{ $ruta ? route($ruta) : ($paginaGeneral ? '' : route('admin.configuracion.index')).'#'.$seccion }}"
                            @if (in_array($seccion, ['credenciales', 'correo'], true)) data-confirmacion-sensible @endif
                            @if ($paginaGeneral && !$ruta) data-ajustes-seccion="{{ $seccion }}" @endif
                            @if ($paginaGeneral && $seccion === 'identidad') aria-current="location"
                            @elseif ($ruta && request()->routeIs($ruta)) aria-current="page" @endif>
                            @svg('heroicon-o-'.$icono, 'ajustes-icono', ['aria-hidden' => 'true'])
                            <span>{{ $titulo }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endforeach
</nav>

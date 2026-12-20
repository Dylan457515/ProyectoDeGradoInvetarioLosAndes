<x-admin-layout tittle="Ajustes | Control" :breadcrumbs="[['name' => 'Ajustes']]">
    @session('status')<p role="status" class="mb-4 rounded-lg bg-emerald-50 px-4 py-3 text-emerald-900">{{ $value }}</p>@endsession
    <x-ajustes-navegacion />
    <form method="post" enctype="multipart/form-data" action="{{ route('admin.configuracion.update') }}" class="space-y-5">
        @csrf
        @method('PUT')
        <x-validation-errors />
        <section id="identidad" class="scroll-mt-24 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="mb-4 text-lg font-semibold">Identidad y contacto</h2>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach (['nombre','empresa','lema','nit','direccion','telefono','pie'] as $campo)
                    <label class="text-sm font-medium text-slate-800">{{ $campos[$campo][3] }}
                        <input name="{{ $campo }}" value="{{ old($campo, $ajustes[$campo]) }}" @required(in_array($campo, ['nombre','empresa']))
                            class="mt-1 block w-full rounded-lg border-slate-300">
                    </label>
                @endforeach
                <label class="text-sm font-medium text-slate-800">Color de marca
                    <input type="color" name="color" value="{{ old('color', $ajustes['color']) }}" class="mt-1 block h-10 w-20 rounded border border-slate-300">
                </label>
            </div>
        </section>
        <section id="marca" class="scroll-mt-24 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="mb-4 text-lg font-semibold">Logo</h2>
            <div class="grid gap-6 lg:grid-cols-[220px_1fr]">
                <div>
                    <canvas id="vista-logo" width="360" height="360" aria-label="Vista previa del logo"
                        class="aspect-square w-full max-w-52 cursor-grab touch-none rounded-xl border border-slate-300 bg-slate-100 active:cursor-grabbing"
                        data-original="{{ route('admin.configuracion.logo-original', absolute: false) }}"></canvas>
                    <p class="mt-2 text-sm text-slate-600" id="estado-vista-logo" aria-live="polite">Sube una imagen para editar su encuadre.</p>
                </div>
                <div class="space-y-4">
                    <label class="block text-sm font-semibold">Subir logo
                        <input id="logo-archivo" name="logo" type="file" accept="image/png,image/jpeg,image/webp"
                            class="mt-2 block w-full text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-blue-50 file:px-4 file:py-2 file:text-blue-800">
                        <span class="block mt-1 text-slate-600">PNG, JPEG o WebP. Hasta 2 MB y 2048 × 2048 px.</span>
                    </label>
                    <div class="flex flex-wrap gap-4">
                        @foreach (['mostrar_logo','logo_login','logo_panel','logo_reportes'] as $campo)
                            <label class="flex items-center gap-2 text-sm">
                                <input type="hidden" name="{{ $campo }}" value="0">
                                <input type="checkbox" name="{{ $campo }}" value="1" @checked(old($campo, $ajustes[$campo])) class="rounded">
                                {{ $campos[$campo][3] }}
                            </label>
                        @endforeach
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="text-sm font-medium">Encuadre
                            <select id="encuadre" name="encuadre" class="mt-1 block w-full rounded-lg border-slate-300">
                                <option value="contener" @selected(old('encuadre', $ajustes['encuadre']) === 'contener')>Mostrar imagen completa</option>
                                <option value="rellenar" @selected(old('encuadre', $ajustes['encuadre']) === 'rellenar')>Llenar el encuadre</option>
                            </select>
                        </label>
                        @foreach (['zoom','horizontal','vertical'] as $campo)
                            <label class="text-sm font-medium">{{ $campos[$campo][3] }}
                                <output for="{{ $campo }}" id="valor-{{ $campo }}" class="float-right text-slate-600"></output>
                                <input id="{{ $campo }}" name="{{ $campo }}" type="range" min="{{ $campo === 'zoom' ? 100 : 0 }}"
                                    max="{{ $campo === 'zoom' ? 250 : 100 }}" value="{{ old($campo, $ajustes[$campo]) }}"
                                    class="mt-2 block w-full accent-blue-700">
                            </label>
                        @endforeach
                    </div>
                    <button id="centrar-logo" type="button" class="ajustes-boton">
                        <x-heroicon-o-arrow-uturn-left class="ajustes-icono" aria-hidden="true" /> Restablecer encuadre
                    </button>
                </div>
            </div>
        </section>
        <section id="operacion" class="scroll-mt-24 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="mb-4 text-lg font-semibold">Operación e impresión</h2>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach (['minimo','reposicion','cobertura','serie_compra','serie_venta'] as $campo)
                    <label class="text-sm font-medium">{{ $campos[$campo][3] }}
                        <input name="{{ $campo }}" type="{{ in_array($campo, ['minimo','reposicion','cobertura']) ? 'number' : 'text' }}"
                            value="{{ old($campo, $ajustes[$campo]) }}" required class="mt-1 block w-full rounded-lg border-slate-300">
                    </label>
                @endforeach
                <label class="text-sm font-medium">Papel de reportes
                    <select name="papel" class="mt-1 block w-full rounded-lg border-slate-300">
                        @foreach (['a4'=>'A4','letter'=>'Carta'] as $valor=>$etiqueta)
                            <option value="{{ $valor }}" @selected(old('papel', $ajustes['papel']) === $valor)>{{ $etiqueta }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="text-sm font-medium">Ancho de comprobante térmico
                    <select name="ticket" class="mt-1 block w-full rounded-lg border-slate-300">
                        @foreach (['80','58'] as $valor)
                            <option value="{{ $valor }}" @selected(old('ticket', $ajustes['ticket']) == $valor)>{{ $valor }} mm</option>
                        @endforeach
                    </select>
                </label>
            </div>
        </section>
        <div class="flex justify-end">
            <button class="ajustes-boton ajustes-boton--primario">
                <x-heroicon-o-check class="ajustes-icono" aria-hidden="true" /> Guardar ajustes
            </button>
        </div>
    </form>
    <x-ajustes-apariencia :ajustes="$ajustes" />
    @if (app(\App\Services\Modulos::class)->visible('pronostico'))
    <section id="estacionalidad" class="mt-7 scroll-mt-24 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="mb-4 text-lg font-semibold">Factores de estacionalidad</h2>
        @forelse ($factores as $factor)
            <form method="post" action="{{ route('admin.configuracion.factor', $factor) }}"
                class="grid items-end gap-3 border-t border-slate-100 py-3 sm:grid-cols-[2fr_1fr_1fr_auto]">
                @csrf
                @method('PUT')
                <p class="font-medium">{{ $factor->nombre_evento }}</p>
                <label class="text-sm">Multiplicador
                    <input name="multiplicador_demanda" type="number" min="0.1" max="10" step="0.01" value="{{ $factor->multiplicador_demanda }}" required class="mt-1 block w-full rounded-lg border-slate-300">
                </label>
                <label class="text-sm">Estado
                    <select name="estado" class="mt-1 block w-full rounded-lg border-slate-300">
                        <option value="activo" @selected($factor->estado === 'activo')>Activo</option>
                        <option value="inactivo" @selected($factor->estado === 'inactivo')>Inactivo</option>
                    </select>
                </label>
                <button class="ajustes-boton">Guardar factor</button>
            </form>
        @empty
            <p class="text-sm text-slate-600">Aún no hay factores configurados.</p>
        @endforelse
    </section>
    @endif
    @can('administrar-ajustes')
        <section id="bases-de-datos" class="mt-7 scroll-mt-24 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-lg font-semibold">Estado de las bases de datos</h2>
            <p class="mb-4 mt-1 text-sm text-slate-600">Comprueba si Control puede leer la base principal y la de auditoría.</p>
            @session('estado_bases')
                <div role="status" class="mb-4">
                    <dl class="grid gap-3 sm:grid-cols-2">
                        @foreach ($value['conexiones'] as $nombre => $disponible)
                            <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-slate-200 px-4 py-3">
                                <dt class="text-sm font-semibold">{{ $nombre }}</dt>
                                <dd @class([
                                    'rounded-full px-2 py-1 text-xs font-semibold',
                                    'bg-emerald-100 text-emerald-900' => $disponible,
                                    'bg-red-100 text-red-900' => !$disponible,
                                ])>{{ $disponible ? 'Conectada' : 'Sin respuesta de lectura' }}</dd>
                            </div>
                        @endforeach
                    </dl>
                    <p class="mt-3 text-xs text-slate-600">Verificado el {{ $value['verificado'] }}</p>
                </div>
            @endsession
            <form method="post" action="{{ route('admin.configuracion.bases.verificar') }}">
                @csrf
                <button class="ajustes-boton ajustes-boton--primario">
                    <x-heroicon-o-circle-stack class="ajustes-icono" aria-hidden="true" /> Verificar conexión
                </button>
            </form>
        </section>
        <section id="seguridad" class="mt-7 scroll-mt-24 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-lg font-semibold">Seguridad de acceso</h2>
            <p class="mb-4 mt-1 text-sm text-slate-600">Al alcanzar el límite de contraseñas incorrectas, el acceso con contraseña para ese correo se bloquea temporalmente.</p>
            <p class="mb-4 text-sm text-slate-700">Para cambiar la política o restablecer ajustes, <a data-confirmacion-sensible data-confirmacion-en-pagina href="{{ route('admin.configuracion.confirmar') }}" class="font-semibold text-blue-800 underline">confirma tu identidad</a> antes de editar. La confirmación dura cinco minutos.</p>
            <form data-confirmacion-sensible method="post" action="{{ route('admin.configuracion.seguridad') }}" class="flex flex-wrap items-end gap-4">
                @csrf
                @method('PUT')
                @foreach (['intentos_login' => 20, 'minutos_bloqueo' => 60] as $campo => $maximo)
                    <label class="text-sm font-medium">{{ $campos[$campo][3] }}
                        <input name="{{ $campo }}" type="number" min="1" max="{{ $maximo }}" required
                            value="{{ old($campo, (int) $ajustes[$campo]) }}" class="mt-1 block w-full rounded-lg border-slate-300">
                    </label>
                @endforeach
                <button class="ajustes-boton ajustes-boton--primario">
                    <x-heroicon-o-check class="ajustes-icono" aria-hidden="true" /> Guardar política de acceso
                </button>
            </form>
        </section>
        <section class="mt-7 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <details>
                <summary class="cursor-pointer font-semibold text-slate-900">Restablecer ajustes</summary>
                <p class="mb-4 mt-2 text-sm text-slate-600">Recupera los valores iniciales de identidad, encuadre del logo cargado, operación, impresión y seguridad. Los bloqueos de acceso vigentes caducan en su plazo original.</p>
                <form data-confirmacion-sensible method="post" action="{{ route('admin.configuracion.restablecer') }}" class="flex flex-wrap items-center gap-4">
                    @csrf
                    <label class="flex items-center gap-2 text-sm">
                        <input type="checkbox" name="confirmar_restablecer" value="1" required class="rounded">
                        Confirmo el restablecimiento de estos ajustes
                    </label>
                    <button class="ajustes-boton ajustes-boton--riesgo">
                        <x-heroicon-o-arrow-uturn-left class="ajustes-icono" aria-hidden="true" /> Restablecer valores iniciales
                    </button>
                </form>
            </details>
        </section>
    @endcan
    @push('js')
    <script>
        const lienzo = document.getElementById('vista-logo');
        const ctx = lienzo.getContext('2d');
        const imagen = new Image();
        const campo = id => document.getElementById(id);
        let origenTemporal;
        let arrastre;
        function dibujarLogo() {
            const lado = lienzo.width;
            ctx.clearRect(0, 0, lado, lado);
            for (const id of ['zoom', 'horizontal', 'vertical']) {
                campo('valor-' + id).value = campo(id).value + '%';
            }
            if (!imagen.naturalWidth) return;
            const modo = campo('encuadre').value;
            const escala = (modo === 'rellenar' ? Math.max : Math.min)(lado / imagen.naturalWidth, lado / imagen.naturalHeight)
                * Number(campo('zoom').value) / 100;
            const ancho = imagen.naturalWidth * escala;
            const alto = imagen.naturalHeight * escala;
            ctx.drawImage(imagen, (lado - ancho) * campo('horizontal').value / 100,
                (lado - alto) * campo('vertical').value / 100, ancho, alto);
            campo('estado-vista-logo').textContent = 'Arrastra la imagen o usa los controles para ajustar su posición.';
        }
        imagen.onload = dibujarLogo;
        imagen.onerror = () => campo('estado-vista-logo').textContent = 'La imagen no se pudo previsualizar.';
        if (lienzo.dataset.original) imagen.src = lienzo.dataset.original;
        campo('logo-archivo').addEventListener('change', event => {
            if (origenTemporal) URL.revokeObjectURL(origenTemporal);
            const archivo = event.target.files[0];
            origenTemporal = archivo ? URL.createObjectURL(archivo) : null;
            if (origenTemporal || lienzo.dataset.original) imagen.src = origenTemporal || lienzo.dataset.original;
        });
        for (const id of ['encuadre', 'zoom', 'horizontal', 'vertical']) campo(id).addEventListener('input', dibujarLogo);
        campo('centrar-logo').addEventListener('click', () => {
            campo('encuadre').value = 'contener';
            campo('zoom').value = 100;
            campo('horizontal').value = campo('vertical').value = 50;
            dibujarLogo();
        });
        lienzo.addEventListener('pointerdown', event => {
            if (!imagen.naturalWidth) return;
            lienzo.setPointerCapture(event.pointerId);
            arrastre = [event.clientX, event.clientY];
        });
        lienzo.addEventListener('pointermove', event => {
            if (!arrastre) return;
            const mover = (id, delta, lado) => campo(id).value = Math.max(0, Math.min(100, Number(campo(id).value) + 100 * delta / lado));
            const rellena = campo('encuadre').value === 'rellenar';
            const escala = (rellena ? Math.max : Math.min)(lienzo.width / imagen.naturalWidth, lienzo.height / imagen.naturalHeight) * campo('zoom').value / 100;
            mover('horizontal', (event.clientX - arrastre[0]) * Math.sign(lienzo.width - imagen.naturalWidth * escala), lienzo.clientWidth);
            mover('vertical', (event.clientY - arrastre[1]) * Math.sign(lienzo.height - imagen.naturalHeight * escala), lienzo.clientHeight);
            arrastre = [event.clientX, event.clientY];
            dibujarLogo();
        });
        lienzo.addEventListener('lostpointercapture', () => arrastre = undefined);
        dibujarLogo();
    </script>
    @endpush
</x-admin-layout>

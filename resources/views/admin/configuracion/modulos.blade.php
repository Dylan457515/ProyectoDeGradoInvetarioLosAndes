<x-admin-layout tittle="Módulos | Control" :breadcrumbs="[['name' => 'Ajustes', 'href' => route('admin.configuracion.index')], ['name' => 'Módulos']]">
    <x-ajustes-marco>
    @include('admin.operaciones.avisos')

    <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <h1 class="text-xl font-semibold text-slate-900">Módulos</h1>
        <p class="mb-3 mt-2 text-sm text-slate-700">Los cambios se aplican a todos los usuarios. Sus permisos por rol y almacén siguen vigentes.</p>
        <ul class="mb-5 space-y-1 text-sm text-slate-700">
            <li><strong>Visible.</strong> Muestra sus accesos y permite usarlo.</li>
            <li><strong>Oculto.</strong> Retira sus accesos principales. Los enlaces directos y sus tareas siguen disponibles.</li>
            <li><strong>Desactivado.</strong> Bloquea el acceso al módulo y conserva sus registros.</li>
        </ul>
        <p class="mb-3 text-sm text-slate-700">Si desactivas Compras, también se bloquean las órdenes de compra. La auditoría sigue registrando cambios aunque desactives su consulta.</p>
        <p class="mb-5 text-sm text-slate-700">Inicio, Usuarios y Ajustes están siempre disponibles. <a data-confirmacion-sensible data-confirmacion-en-pagina class="font-semibold text-blue-800 underline" href="{{ route('admin.configuracion.modulos.confirmar') }}">Confirma tu contraseña</a> antes de guardar o restablecer.</p>

        <form data-confirmacion-sensible method="post" action="{{ route('admin.configuracion.modulos.update') }}" class="space-y-5">
            @csrf
            @method('PUT')
            <div class="grid gap-x-6 gap-y-2 md:grid-cols-2">
                @foreach ($catalogo as $modulo => [$nombre])
                    <label class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-slate-200 px-3 py-2 text-sm font-medium text-slate-900">
                        <span>{{ $nombre }}</span>
                        <select name="modulos[{{ $modulo }}]" class="w-36 rounded-md border-slate-300 text-sm">
                            @foreach ($opciones as $valor => $etiqueta)
                                <option value="{{ $valor }}" @selected(old('modulos.'.$modulo, $estados[$modulo]) === $valor)>{{ $etiqueta }}</option>
                            @endforeach
                        </select>
                    </label>
                @endforeach
            </div>
            <button class="ajustes-boton ajustes-boton--primario">
                <x-heroicon-o-check class="ajustes-icono" aria-hidden="true" /> Guardar módulos
            </button>
        </form>
    </section>
    <section class="mt-5 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <details>
            <summary class="cursor-pointer font-semibold text-slate-900">Restablecer módulos</summary>
            <form data-confirmacion-sensible method="post" action="{{ route('admin.configuracion.modulos.restablecer') }}" class="mt-3 flex flex-wrap items-center gap-3 text-sm">
                @csrf
                <label class="flex items-center gap-2"><input type="checkbox" name="confirmar" value="1" required class="rounded"> Confirmo que quiero volver a mostrar y activar todos los módulos</label>
                <button class="ajustes-boton ajustes-boton--riesgo">
                    <x-heroicon-o-arrow-uturn-left class="ajustes-icono" aria-hidden="true" /> Restablecer módulos
                </button>
            </form>
        </details>
    </section>
    </x-ajustes-marco>
</x-admin-layout>

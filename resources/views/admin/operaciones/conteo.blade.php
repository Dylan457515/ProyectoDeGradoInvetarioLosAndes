<x-admin-layout tittle="Detalle del conteo" :breadcrumbs="[['name' => 'Conteo físico', 'href' => route('admin.conteos.index')], ['name' => 'Conteo #'.$conteo->id]]">
    <div class="space-y-5">
        @include('admin.operaciones.avisos')
        <x-wire-card :title="'Conteo #'.$conteo->id.' · '.$almacen->nombre">
            <p class="mb-3 text-sm"><strong>{{ ucfirst($conteo->estado) }}</strong> · {{ $conteo->motivo }}</p>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-100"><tr><th class="p-2">Producto</th><th class="p-2 text-right">Saldo registrado</th><th class="p-2 text-right">Conteo</th><th class="p-2 text-right">Diferencia</th></tr></thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($lineas as $linea)
                            <tr><td class="p-2">{{ $linea->nombre }} · {{ $linea->sku }}</td><td class="p-2 text-right">{{ $linea->existencia }}</td><td class="p-2 text-right">{{ $linea->cantidad }}</td><td class="p-2 text-right">{{ sprintf('%+d', $linea->cantidad - $linea->existencia) }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @can('gestionar-catalogos')
                @if ($conteo->estado === 'pendiente')
                    @if (now()->timestamp - (int) session('auth.password_confirmed_at', 0) >= 300)
                        <a data-confirmacion-sensible class="mt-4 inline-block rounded-lg bg-blue-800 px-4 py-2 text-sm font-semibold text-white" href="{{ route('admin.conteos.confirmar', $conteo) }}">Confirmar identidad para resolver</a>
                    @else
                        <form data-confirmacion-sensible method="post" action="{{ route('admin.conteos.resolver', $conteo) }}" class="mt-4 flex flex-wrap gap-2">
                            @csrf
                            <button name="decision" value="aprobado" class="rounded-lg bg-blue-800 px-4 py-2 text-sm font-semibold text-white">Aprobar y ajustar Kárdex</button>
                            <button name="decision" value="descartado" class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold"
                                data-confirmar-operacion="¿Descartar este conteo? El inventario conservará el saldo registrado.">Descartar conteo</button>
                        </form>
                    @endif
                @endif
            @endcan
        </x-wire-card>
    </div>
</x-admin-layout>

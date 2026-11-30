<x-admin-layout tittle="Órdenes de compra" :breadcrumbs="[['name' => 'Inicio', 'href' => route('admin.dashboard')], ['name' => 'Órdenes de compra']]">
    <div class="space-y-5">
        @include('admin.operaciones.avisos')
        <x-wire-card title="Emitir orden de compra">
            <form method="post" action="{{ route('admin.ordenes.store') }}" class="space-y-4">
                @csrf
                <div class="grid gap-3 sm:grid-cols-2">
                    <label class="text-sm">Almacén de recepción
                        <select name="almacen_id" class="mt-1 block w-full rounded-md border-gray-300" required>
                            @foreach ($almacenes as $almacen)
                                <option value="{{ $almacen->id }}" @selected(old('almacen_id', $almacenSugerido) == $almacen->id)>{{ $almacen->nombre }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="text-sm">Proveedor
                        <select name="proveedor_id" class="mt-1 block w-full rounded-md border-gray-300" required>
                            <option value="">Seleccionar</option>
                            @foreach ($proveedores as $proveedor)
                                <option value="{{ $proveedor->id }}" @selected(old('proveedor_id', $proveedorSugerido) == $proveedor->id)>{{ $proveedor->nombre }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="text-sm">Fecha prevista de entrega (opcional)
                        <input name="fecha_entrega_prevista" type="date" min="{{ now()->toDateString() }}"
                            value="{{ old('fecha_entrega_prevista') }}" class="mt-1 block w-full rounded-md border-gray-300">
                    </label>
                </div>
                @include('admin.operaciones.lineas', ['esOrden' => true, 'sugerencia' => [
                    'producto_id' => request()->integer('producto_id'),
                    'cantidad' => request()->integer('cantidad') > 0 ? min(request()->integer('cantidad'), 1000000) : '',
                ]])
                <label class="block text-sm">Observación
                    <input name="observacion" value="{{ old('observacion') }}" maxlength="255" class="mt-1 block w-full rounded-md border-gray-300">
                </label>
                <button class="rounded-lg bg-blue-800 px-4 py-2 text-sm font-semibold text-white">Emitir orden</button>
            </form>
        </x-wire-card>
        <x-wire-card title="Historial de órdenes">
            <ul class="divide-y divide-gray-200">
                @forelse ($ordenes as $orden)
                    <li class="flex flex-wrap justify-between gap-2 py-3">
                        <a class="font-semibold text-blue-800 underline" href="{{ route('admin.ordenes.show', $orden) }}">{{ $orden->serie }}-{{ $orden->correlativo }} · {{ $orden->Proveedores?->nombre }}</a>
                        <span>
                            @if ($ordenesAtrasadas->has($orden->id))
                                <span class="mr-1 rounded-full bg-amber-100 px-2 py-1 text-xs font-semibold text-amber-900">Atrasada</span>
                            @endif
                            {{ ucfirst(str_replace('_', ' ', $orden->estado)) }} · Bs. {{ number_format($orden->total, 2) }}
                        </span>
                    </li>
                @empty
                    <li class="py-3 text-gray-600">Aún no hay órdenes registradas.</li>
                @endforelse
            </ul>
            {{ $ordenes->links() }}
        </x-wire-card>
    </div>
</x-admin-layout>

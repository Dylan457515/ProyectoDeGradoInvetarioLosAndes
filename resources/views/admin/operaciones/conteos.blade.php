<x-admin-layout tittle="Conteo físico" :breadcrumbs="[['name' => 'Inicio', 'href' => route('admin.dashboard')], ['name' => 'Conteo físico']]">
    <div class="space-y-5">
        @include('admin.operaciones.avisos')
        <x-wire-card title="Registrar conteo físico">
            <form method="post" action="{{ route('admin.conteos.store') }}" class="space-y-4">
                @csrf
                <label class="block text-sm">Almacén
                    <select name="almacen_id" class="mt-1 block w-full max-w-sm rounded-md border-gray-300" required>
                        @foreach ($almacenes as $almacen)
                            <option value="{{ $almacen->id }}" @selected(old('almacen_id', session('sucursal_activa_id')) == $almacen->id)>{{ $almacen->nombre }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block text-sm">Motivo del conteo
                    <textarea name="motivo" maxlength="500" class="mt-1 block w-full rounded-md border-gray-300" required>{{ old('motivo') }}</textarea>
                </label>
                @include('admin.operaciones.lineas', ['esOrden' => false])
                <button class="rounded-lg bg-blue-800 px-4 py-2 text-sm font-semibold text-white">Enviar a revisión</button>
            </form>
        </x-wire-card>
        <x-wire-card title="Historial de conteos">
            <ul class="divide-y divide-gray-200">
                @forelse ($conteos as $conteo)
                    <li class="flex flex-wrap justify-between gap-2 py-3">
                        <a class="font-semibold text-blue-800 underline" href="{{ route('admin.conteos.show', $conteo) }}">Conteo #{{ $conteo->id }} · {{ $conteo->almacen }}</a>
                        <span>{{ ucfirst($conteo->estado) }} · {{ $conteo->created_at->format('d/m/Y H:i') }}</span>
                    </li>
                @empty
                    <li class="py-3 text-gray-600">Aún no hay conteos registrados.</li>
                @endforelse
            </ul>
            {{ $conteos->links() }}
        </x-wire-card>
    </div>
</x-admin-layout>

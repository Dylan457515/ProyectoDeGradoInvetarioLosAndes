<x-admin-layout tittle="Usuarios | Control" :breadcrumbs="[['name' => 'Usuarios']]">
    <x-slot name="action">
        <a data-confirmacion-sensible href="{{ route('admin.usuarios.create') }}" class="inline-flex rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-800">Nuevo usuario</a>
    </x-slot>
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        @session('status')<p role="status" class="border-b border-emerald-100 bg-emerald-50 px-5 py-3 text-emerald-900">{{ $value }}</p>@endsession
        @error('desbloqueo')<p role="alert" class="border-b border-red-100 bg-red-50 px-5 py-3 text-red-900">{{ $message }}</p>@enderror
        <form method="get" class="flex gap-2 p-4">
            <label for="buscar" class="sr-only">Buscar por nombre o correo</label>
            <input id="buscar" name="buscar" value="{{ $busqueda }}" placeholder="Nombre o correo" class="w-full max-w-sm rounded-lg border-slate-300">
            <button class="rounded-lg border border-slate-300 px-4 text-sm font-semibold">Buscar</button>
        </form>
        <div class="relative overflow-x-auto">
            <table class="w-full whitespace-nowrap text-left text-sm">
                <thead class="bg-slate-100 text-slate-700"><tr>
                    @foreach (['Usuario', 'Rol', 'Almacén', 'Estado', 'Conexión', 'Acción'] as $col)
                        <th scope="col" class="px-5 py-3">{{ $col }}</th>
                    @endforeach
                </tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($usuarios as $usuario)
                        <tr>
                            <td class="px-5 py-3"><strong>{{ $usuario->name }}</strong><span class="block text-slate-600">{{ $usuario->email }}</span></td>
                            <td class="px-5 py-3">{{ $usuario->nombre_rol }}</td>
                            <td class="px-5 py-3">{{ $usuario->almacen?->nombre ?? 'Todos' }}</td>
                            <td class="px-5 py-3">
                                @if ($bloqueos[$usuario->id])
                                    <span class="rounded-full bg-amber-100 px-2.5 py-1 font-medium text-amber-900">Bloqueo temporal</span>
                                @else
                                    <span class="{{ $usuario->activo ? 'text-emerald-800' : 'text-slate-600' }}">{{ $usuario->activo ? 'Activo' : 'Inactivo' }}</span>
                                @endif
                            </td>
                            <td class="px-5 py-3">
                                @if ($usuario->activo)
                                    <span data-presencia-usuario="{{ $usuario->getAuthIdentifierForBroadcasting() }}" data-estado="pendiente"
                                        class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700 before:size-1.5 before:rounded-full before:bg-current data-[estado=en-linea]:bg-emerald-100 data-[estado=en-linea]:text-emerald-900 data-[estado=desconectado]:bg-red-100 data-[estado=desconectado]:text-red-900">{{ config('broadcasting.default') === 'reverb' && !request()->attributes->get('control.acceso_local_demostracion') ? 'Conectando…' : 'Sin señal' }}</span>
                                @else
                                    <span class="text-slate-500" aria-label="Cuenta inactiva">—</span>
                                @endif
                            </td>
                            <td class="px-5 py-3">
                                <div class="flex items-center gap-3">
                                    <x-accion-icono icono="fa-pen-to-square" etiqueta="Editar a {{ $usuario->name }}"
                                        :href="route('admin.usuarios.edit', $usuario)" data-confirmacion-sensible />
                                    @if ($bloqueos[$usuario->id])
                                        <form data-confirmacion-sensible method="post" action="{{ route('admin.usuarios.desbloquear', ['usuario' => $usuario, 'buscar' => $busqueda, 'page' => $usuarios->currentPage()]) }}">
                                            @csrf
                                            <button class="rounded-lg border border-blue-300 px-3 py-1.5 font-semibold text-blue-800 hover:bg-blue-50">
                                                Desbloquear<span class="sr-only"> a {{ $usuario->name }}</span>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="p-5 text-slate-600">No se encontraron usuarios.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $usuarios->links() }}</div>
    </div>
</x-admin-layout>

<x-admin-layout tittle="Integraciones API" :breadcrumbs="[['name' => 'Inicio', 'href' => route('admin.dashboard')], ['name' => 'Integraciones API']]">
    <div class="space-y-5">
        @include('admin.operaciones.avisos')
        @php($confirmado = now()->timestamp - (int) session('auth.password_confirmed_at', 0) < 300)
        <x-wire-card title="Acceso para sistemas externos">
            <p class="mb-4 text-sm text-slate-700">Crea un token por dispositivo o integración. El acceso respeta los permisos y el almacén de tu cuenta.</p>
            @if ($confirmado)
                <form data-confirmacion-sensible method="post" action="{{ route('admin.integraciones.store') }}" class="space-y-4">
                    @csrf
                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="text-sm font-semibold">Nombre del dispositivo
                            <input name="nombre" maxlength="80" value="{{ old('nombre') }}" required class="mt-1 block w-full rounded-md border-slate-300" placeholder="Ej. lector de almacén">
                        </label>
                        <label class="text-sm font-semibold">Vigencia en días
                            <input name="dias" type="number" value="{{ old('dias', 30) }}" min="1" max="90" required class="mt-1 block w-full rounded-md border-slate-300">
                        </label>
                    </div>
                    @can('api-registrar-conteos')
                        <label class="block text-sm"><input type="checkbox" name="conteos" value="1" @checked(old('conteos'))> Permitir registrar conteos pendientes de revisión</label>
                    @endcan
                    <button class="rounded-lg bg-blue-800 px-4 py-2 text-sm font-semibold text-white">Crear token</button>
                </form>
            @else
                <a data-confirmacion-sensible href="{{ route('admin.integraciones.confirmar') }}" class="inline-block rounded-lg bg-blue-800 px-4 py-2 text-sm font-semibold text-white">Confirmar identidad para gestionar tokens</a>
            @endif
        </x-wire-card>
        <x-wire-card title="Mis tokens">
            <ul class="divide-y divide-slate-200">
                @forelse ($tokens as $token)
                    <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                        <div>
                            <p class="font-semibold text-slate-900">{{ $token->name }}</p>
                            <p class="text-sm text-slate-700">Consulta de inventario @if (in_array('conteos:registrar', $token->abilities, true)) · Registro de conteos @endif</p>
                            <p class="text-sm text-slate-600">Vence {{ $token->expires_at?->format('d/m/Y H:i') ?? 'sin fecha' }} · Último uso {{ $token->last_used_at?->format('d/m/Y H:i') ?? 'Sin uso' }}</p>
                        </div>
                        @if ($confirmado)
                            <form data-confirmar-operacion="¿Revocar este token? Las aplicaciones que lo usan perderán el acceso." data-confirmacion-sensible method="post" action="{{ route('admin.integraciones.destroy', $token->id) }}">
                                @csrf
                                @method('DELETE')
                                <button class="rounded-lg border border-red-200 px-3 py-2 text-sm font-semibold text-red-800">Revocar</button>
                            </form>
                        @endif
                    </li>
                @empty
                    <li class="py-3 text-sm text-slate-600">Todavía no tienes tokens.</li>
                @endforelse
            </ul>
            {{ $tokens->links() }}
        </x-wire-card>
    </div>
</x-admin-layout>

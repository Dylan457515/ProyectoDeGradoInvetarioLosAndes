<div class="relative" x-data="{ abierto: false }" wire:poll.60s="refrescar">
    <button @click="abierto = !abierto" :aria-expanded="abierto.toString()" type="button"
        aria-controls="panel-avisos" aria-label="Notificaciones" class="relative rounded-full p-2 text-slate-600 hover:bg-slate-100">
        <svg aria-hidden="true" class="size-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 20a2 2 0 0 0 4 0"/>
        </svg>
        @if ($noLeidos)
            <span class="absolute -right-1 -top-1 rounded-full bg-red-700 px-1.5 text-xs font-semibold text-white">{{ $noLeidos > 99 ? '99+' : $noLeidos }}</span>
        @endif
    </button>
    <section id="panel-avisos" x-show="abierto" x-cloak @click.outside="abierto = false" @keydown.escape="abierto = false"
        class="absolute -right-10 z-50 mt-2 w-72 rounded-xl border border-slate-200 bg-white shadow-xl sm:right-0 sm:w-96">
        <div class="flex items-center justify-between gap-2 border-b border-slate-200 px-4 py-3">
            <h2 class="text-sm font-semibold text-slate-900">Notificaciones</h2>
            @if ($noLeidos)
                <button type="button" wire:click="leerTodos" class="text-xs font-semibold text-blue-800 hover:underline">Marcar todas como leídas</button>
            @endif
        </div>
        <ul class="max-h-80 divide-y divide-slate-100 overflow-y-auto">
            @forelse ($avisos as $aviso)
                <li wire:key="aviso-{{ $aviso->id }}">
                    <button type="button" wire:click="abrir('{{ $aviso->id }}')" @class([
                        'block w-full px-4 py-3 text-left hover:bg-slate-100',
                        'bg-blue-50' => $aviso->read_at === null,
                    ])>
                        <span class="block text-sm font-semibold text-slate-900">{{ $aviso->data['titulo'] }}</span>
                        <span class="block text-xs text-slate-700">{{ $aviso->data['mensaje'] }}</span>
                        <span class="mt-1 block text-xs text-slate-500">{{ $aviso->created_at->diffForHumans() }}</span>
                    </button>
                </li>
            @empty
                <li class="px-4 py-6 text-sm text-slate-600">Aún no tienes notificaciones.</li>
            @endforelse
        </ul>
    </section>
</div>

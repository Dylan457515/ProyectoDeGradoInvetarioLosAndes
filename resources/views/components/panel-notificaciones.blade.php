@props(['avisos', 'noLeidos', 'nativo' => false])

<section {{ $attributes->class('absolute -right-10 z-50 mt-2 w-72 rounded-xl border border-slate-200 bg-white shadow-xl sm:right-0 sm:w-96') }}>
    <div class="flex items-center justify-between gap-2 border-b border-slate-200 px-4 py-3">
        <h2 class="text-sm font-semibold text-slate-900">Notificaciones</h2>
        @if ($noLeidos)
            @if ($nativo)
                <form method="post" action="{{ route('admin.avisos.leer-todos') }}" data-leer-todos>
                    @csrf
                    <button class="text-xs font-semibold text-blue-800 hover:underline">Marcar todas como leídas</button>
                </form>
            @else
                <button type="button" wire:click="leerTodos" class="text-xs font-semibold text-blue-800 hover:underline">Marcar todas como leídas</button>
            @endif
        @endif
    </div>
    @if ($nativo)
        <p data-error-avisos role="alert" hidden class="px-4 pt-2 text-xs text-red-700"></p>
    @endif
    <ul class="max-h-80 divide-y divide-slate-100 overflow-y-auto">
        @forelse ($avisos as $aviso)
            <li @unless ($nativo) wire:key="aviso-{{ $aviso->id }}" @endunless>
                @if ($nativo)
                    <form method="post" action="{{ route('admin.avisos.abrir', $aviso->id) }}">
                        @csrf
                @endif
                <button type="{{ $nativo ? 'submit' : 'button' }}"
                    @if ($nativo && $aviso->read_at === null) data-aviso-no-leido @endif
                    @unless ($nativo) wire:click="abrir('{{ $aviso->id }}')" @endunless
                    @class(['block w-full px-4 py-3 text-left hover:bg-slate-100', 'bg-blue-50' => $aviso->read_at === null])>
                    <span class="block text-sm font-semibold text-slate-900">{{ $aviso->data['titulo'] }}</span>
                    <span class="block text-xs text-slate-700">{{ $aviso->data['mensaje'] }}</span>
                    <span class="mt-1 block text-xs text-slate-500">{{ $aviso->created_at->diffForHumans() }}</span>
                </button>
                @if ($nativo)
                    </form>
                @endif
            </li>
        @empty
            <li class="px-4 py-6 text-sm text-slate-600">Aún no tienes notificaciones.</li>
        @endforelse
    </ul>
</section>

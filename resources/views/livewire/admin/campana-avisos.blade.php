<div class="relative" x-data="{ abierto: false }" wire:poll.60s="refrescar">
    <button @click="abierto = !abierto" :aria-expanded="abierto.toString()" type="button"
        aria-controls="panel-avisos" aria-label="Notificaciones" class="relative rounded-full p-2 text-slate-600 hover:bg-slate-100">
        <x-icono-campana :$noLeidos />
    </button>
    <x-panel-notificaciones id="panel-avisos" :$avisos :$noLeidos x-show="abierto" x-cloak
        @click.outside="abierto = false" @keydown.escape="abierto = false" />
</div>

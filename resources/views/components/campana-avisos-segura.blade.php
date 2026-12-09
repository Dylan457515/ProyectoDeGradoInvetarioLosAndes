@php
    $consulta = \App\Services\AvisosOperativos::consultaPara(auth()->user());
    $avisos = (clone $consulta)->latest()->limit(12)->get();
    $noLeidos = $consulta->whereNull('read_at')->count();
@endphp

<details data-campana-segura class="relative">
    <summary class="relative flex cursor-pointer list-none rounded-full p-2 text-slate-600 hover:bg-slate-100 [&::-webkit-details-marker]:hidden"
        aria-controls="panel-avisos-seguro">
        <span class="sr-only">Notificaciones</span>
        <x-icono-campana :$noLeidos />
    </summary>
    <x-panel-notificaciones id="panel-avisos-seguro" :$avisos :$noLeidos nativo />
</details>

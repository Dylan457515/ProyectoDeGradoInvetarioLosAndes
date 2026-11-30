@props(['documento', 'registro'])

@if (auth()->user()->can('consultar-auditoria') && app(\App\Services\Modulos::class)->visible('auditoria'))
    <a href="{{ route('admin.auditoria.historial', [$documento, $registro]) }}" class="ajustes-boton">
        <x-heroicon-o-clock class="ajustes-icono" aria-hidden="true" /> Historial de auditoría
    </a>
@endif

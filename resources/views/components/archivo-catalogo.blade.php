@props(['catalogo', 'registro'])

@php($archivado = $registro->archivado_en !== null)
<form action="{{ route('admin.catalogos.archivo', [$catalogo, $registro->getKey()]) }}" method="POST" class="inline-block"
    data-confirmar-operacion="{{ $archivado ? '¿Reactivar este registro?' : '¿Archivar este registro?' }}">
    @csrf
    @method('PATCH')
    <input type="hidden" name="archivado" value="{{ $archivado ? 0 : 1 }}">
    <button type="submit" @class(['text-sm font-semibold hover:underline', 'text-emerald-700' => $archivado, 'text-slate-700' => !$archivado])>
        {{ $archivado ? 'Reactivar' : 'Archivar' }}
    </button>
</form>

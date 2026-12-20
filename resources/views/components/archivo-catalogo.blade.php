@props(['catalogo', 'registro'])

@php($archivado = $registro->archivado_en !== null)
@php($accion = $archivado ? 'Reactivar' : 'Archivar')
<form action="{{ route('admin.catalogos.archivo', [$catalogo, $registro->getKey()]) }}" method="POST" class="inline-block"
    data-confirmar-operacion="¿{{ $accion }} este registro?">
    @csrf
    @method('PATCH')
    <input type="hidden" name="archivado" value="{{ $archivado ? 0 : 1 }}">
    <button type="submit" aria-label="{{ $accion }}" title="{{ $accion }}"
        @class([
            'inline-flex h-9 w-9 items-center justify-center rounded-md text-sm focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2',
            'text-emerald-700 hover:bg-emerald-50' => $archivado,
            'text-slate-700 hover:bg-slate-100' => !$archivado,
        ])>
        <i @class(['fa-solid', 'fa-box-archive' => !$archivado, 'fa-rotate-left' => $archivado]) aria-hidden="true"></i>
    </button>
</form>

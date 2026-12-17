@props(['id'])

@php
    $sucursales = \App\Models\Almacenes::activos()->orderBy('nombre')->get();
    $sucursalActiva = session('sucursal_activa_id');
@endphp

<form action="{{ route('admin.sucursal.cambiar') }}" method="post" {{ $attributes }}>
    @csrf
    <label for="{{ $id }}" class="block text-xs font-semibold uppercase tracking-wide">Sede</label>
    <select id="{{ $id }}" name="sucursal_id" onchange="this.form.requestSubmit()"
        class="w-full max-w-full rounded-md border-gray-300 bg-gray-50 px-2 py-1 text-sm text-gray-700 focus:border-blue-500 focus:ring-blue-500 sm:w-auto sm:max-w-40 lg:max-w-60">
        <option value="" @selected(!$sucursalActiva)>Vista global consolidada</option>
        @foreach ($sucursales as $sucursal)
            <option value="{{ $sucursal->id }}" @selected($sucursalActiva == $sucursal->id)>{{ $sucursal->nombre }}</option>
        @endforeach
    </select>
</form>

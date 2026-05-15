<x-admin-layout 
tittle="Editar Proveedor | Inventario"
:breadcrumbs="[
    [
        'name' => 'Dashboard',
        'href' => route('admin.dashboard'),
    ],
    [
        'name' => 'Proveedores',
        'href' => route('admin.proveedores.index'),
    ],
    [
        'name' => 'Editar',
    ]
]">

    <x-wire-card>
        <form action="{{ route('admin.proveedores.update', $proveedore) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="mb-4 grid grid-cols-2 gap-4">
                <x-wire-input name="nombre" label="Razón Social / Nombre" value="{{ old('nombre', $proveedore->nombre) }}" required />
                
                <div class="grid grid-cols-2 gap-2">
                    <x-wire-native-select label="Tipo Doc." name="identidad_id" required>
                        <option value="">Seleccionar</option>
                        @foreach($identidades as $identidad)
                            <option value="{{ $identidad->id }}" {{ old('identidad_id', $proveedore->identidad_id) == $identidad->id ? 'selected' : '' }}>
                                {{ $identidad->nombre }}
                            </option>
                        @endforeach
                    </x-wire-native-select>
                    <x-wire-input name="numero_documento" label="Número" value="{{ old('numero_documento', $proveedore->numero_documento) }}" required />
                </div>
            </div>

            <div class="mb-4 grid grid-cols-3 gap-4">
                <x-wire-input name="telefono" label="Teléfono" value="{{ old('telefono', $proveedore->telefono) }}" />
                <x-wire-input name="email" label="Correo Electrónico" type="email" value="{{ old('email', $proveedore->email) }}" />
                <x-wire-input name="direccion" label="Dirección" value="{{ old('direccion', $proveedore->direccion) }}" />
            </div>

            <div class="flex justify-end">
                <x-wire-button type="submit" blue>Actualizar Proveedor</x-wire-button>
            </div>
        </form>
    </x-wire-card>

</x-admin-layout>

<x-admin-layout 
tittle="Editar Cliente | Control"
:breadcrumbs="[
    [
        'name' => 'Dashboard',
        'href' => route('admin.dashboard'),
    ],
    [
        'name' => 'Clientes',
        'href' => route('admin.clientes.index'),
    ],
    [
        'name' => 'Editar',
    ]
]">

    <x-wire-card>
        <form action="{{ route('admin.clientes.update', $cliente) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="mb-4 grid grid-cols-2 gap-4">
                <x-wire-input name="nombre" label="Nombre Completo" value="{{ old('nombre', $cliente->nombre) }}" required />
                
                <div class="grid grid-cols-2 gap-2">
                    <x-wire-native-select label="Tipo Doc." name="identidad_id" required>
                        <option value="">Seleccionar</option>
                        @foreach($identidades as $identidad)
                            <option value="{{ $identidad->id }}" {{ old('identidad_id', $cliente->identidad_id) == $identidad->id ? 'selected' : '' }}>
                                {{ $identidad->nombre }}
                            </option>
                        @endforeach
                    </x-wire-native-select>
                    <x-wire-input name="numero_documento" label="Número" value="{{ old('numero_documento', $cliente->numero_documento) }}" required />
                </div>
            </div>

            <div class="flex justify-end">
                <x-wire-button type="submit" blue label="Actualizar Cliente" />
            </div>
        </form>
    </x-wire-card>

</x-admin-layout>

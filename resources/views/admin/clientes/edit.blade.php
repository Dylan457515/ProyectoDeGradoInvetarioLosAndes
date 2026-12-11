<x-admin-layout 
tittle="Editar Cliente | Control"
:breadcrumbs="[
    [
        'name' => 'Inicio',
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

            <div class="mb-4 grid gap-4 sm:grid-cols-2">
                <x-nombre-cliente :value="old('nombre', $cliente->nombre)" />
                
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
                <x-telefono-contacto :value="old('telefono', $cliente->telefono)" />
            </div>

            <div class="flex justify-end">
                <x-wire-button type="submit" blue label="Actualizar Cliente" />
            </div>
        </form>
    </x-wire-card>

</x-admin-layout>

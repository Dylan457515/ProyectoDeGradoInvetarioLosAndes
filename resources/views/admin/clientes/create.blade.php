<x-admin-layout 
tittle="Nuevo Cliente | Control"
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
        'name' => 'Nuevo',
    ]
]">

    <x-wire-card>
        <form action="{{ route('admin.clientes.store') }}" method="POST">
            @csrf

            <div class="mb-4 grid grid-cols-2 gap-4">
                <x-wire-input name="nombre" label="Nombre Completo" value="{{ old('nombre') }}" required />
                
                <div class="grid grid-cols-2 gap-2">
                    <x-wire-native-select label="Tipo Doc." name="identidad_id" required>
                        <option value="">Seleccionar</option>
                        @foreach($identidades as $identidad)
                            <option value="{{ $identidad->id }}" {{ old('identidad_id') == $identidad->id ? 'selected' : '' }}>
                                {{ $identidad->nombre }}
                            </option>
                        @endforeach
                    </x-wire-native-select>
                    <x-wire-input name="numero_documento" label="Número" value="{{ old('numero_documento') }}" required />
                </div>
            </div>

            <div class="flex justify-end">
                <x-wire-button type="submit" blue label="Guardar Cliente" />
            </div>
        </form>
    </x-wire-card>

</x-admin-layout>

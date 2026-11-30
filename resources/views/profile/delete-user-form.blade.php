<x-action-section>
    <x-slot name="title">
        {{ __('Delete Account') }}
    </x-slot>

    <x-slot name="description">
        {{ __('Permanently delete your account.') }}
    </x-slot>

    <x-slot name="content">
        <div class="max-w-xl text-sm text-gray-600">
            {{ __('Once your account is deleted, all of its resources and data will be permanently deleted. Before deleting your account, please download any data or information that you wish to retain.') }}
        </div>

        <div class="mt-5">
            <x-danger-button wire:click="confirmUserDeletion" wire:loading.attr="disabled">
                {{ __('Delete Account') }}
            </x-danger-button>
        </div>

        <x-confirmacion-perfil id="confirmacion-eliminar-cuenta" modelo="confirmingUserDeletion"
            accion="deleteUser" cancelar="$toggle('confirmingUserDeletion')" evento="confirming-delete-user"
            :titulo="__('Delete Account')" :boton="__('Delete Account')" peligro
            descripcion="La cuenta se eliminará de forma permanente. Escribe tu contraseña para confirmar." />
    </x-slot>
</x-action-section>

<x-pantalla-sensible-layout titulo="Claves API y permisos" ajustes>
    <x-confirmacion-contrasena id="confirmar-credenciales" :nonce="$nonce"
        :accion="route('admin.configuracion.credenciales.confirmar.store')"
        :cancelar="route('admin.configuracion.index')"
        descripcion="Escribe tu contraseña de Control para abrir las claves API y los permisos de integración." />
</x-pantalla-sensible-layout>

<x-pantalla-sensible-layout :titulo="$seccion" :inicio="$puedeVolver">
    <x-confirmacion-contrasena id="confirmar-accion" :nonce="$nonce" :accion="route('password.confirm')"
        :cancelar="$puedeVolver ? route('password.confirm.cancelar') : null" :cancelar-post="$puedeVolver" cerrar-sesion
        descripcion="Escribe tu contraseña de Control para continuar con esta acción." />
</x-pantalla-sensible-layout>

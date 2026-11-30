import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

export function conectarPanel({ reverbKey, reverbUsuario, reverbStock }) {
    if (!reverbUsuario && !reverbStock) return;

    window.Pusher = Pusher;
    const seguro = location.protocol === 'https:';
    const puerto = Number(location.port || (seguro ? 443 : 80));
    const echo = new Echo({
        broadcaster: 'reverb',
        key: reverbKey,
        wsHost: location.hostname,
        wsPort: puerto,
        wssPort: puerto,
        forceTLS: seguro,
        enabledTransports: ['ws', 'wss'],
        disableStats: true,
        authEndpoint: '/broadcasting/auth',
        auth: { headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content } },
    });

    if (reverbUsuario) {
        echo.private(`control.usuarios.${reverbUsuario}`)
            .listen('.avisos-cambio', () => window.Livewire?.dispatch('control-avisos-cambio'));
    }

    if (reverbStock) {
        let refresco;
        const actualizar = () => {
            clearTimeout(refresco);
            refresco = setTimeout(() => window.Livewire?.dispatch('control-stock-cambio'), 450);
        };
        echo.private(`control.stock.${reverbStock}`).listen('.stock-cambio', actualizar);
        const conexion = echo.connector.pusher.connection;
        let primeraConexion = true;
        conexion.bind('connected', () => {
            if (!primeraConexion) actualizar();
            primeraConexion = false;
        });
    }
}

import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

export function conectarPanel({ reverbKey, reverbUsuario, reverbStock, reverbPresencia }) {
    if (!reverbUsuario && !reverbStock && reverbPresencia === undefined) return;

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

    if (reverbPresencia !== undefined) conectarPresencia(echo);
}

function conectarPresencia(echo) {
    const indicadores = document.querySelectorAll('[data-presencia-usuario]');
    const presentes = new Set();

    function mostrar(disponible) {
        for (const indicador of indicadores) {
            const enLinea = disponible && presentes.has(indicador.dataset.presenciaUsuario);
            indicador.dataset.estado = enLinea ? 'en-linea' : disponible ? 'desconectado' : 'pendiente';
            indicador.textContent = enLinea ? 'En línea' : disponible ? 'Desconectado' : 'Sin señal';
        }
    }

    echo.join('control.presencia')
        .here(usuarios => {
            presentes.clear();
            usuarios.forEach(usuario => presentes.add(usuario.identificador));
            mostrar(true);
        })
        .joining(usuario => {
            presentes.add(usuario.identificador);
            mostrar(true);
        })
        .leaving(usuario => {
            presentes.delete(usuario.identificador);
            mostrar(true);
        })
        .error(() => mostrar(false));

    const cliente = echo.connector.pusher;
    cliente.connection.bind('state_change', ({ previous, current }) => {
        if (previous === 'connected' || ['unavailable', 'failed'].includes(current)) mostrar(false);
    });
    window.addEventListener('pagehide', () => cliente.disconnect());
    window.addEventListener('pageshow', evento => {
        if (evento.persisted) cliente.connect();
    });
}

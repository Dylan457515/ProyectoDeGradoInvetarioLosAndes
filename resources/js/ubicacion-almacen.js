import { icon, map, marker, tileLayer } from 'leaflet';
import 'leaflet/dist/leaflet.css';
import pin from 'leaflet/dist/images/marker-icon.png';
import pinRetina from 'leaflet/dist/images/marker-icon-2x.png';
import sombra from 'leaflet/dist/images/marker-shadow.png';

const centroInicial = [-16.507, -68.177];
const icono = icon({
    iconUrl: pin, iconRetinaUrl: pinRetina, shadowUrl: sombra,
    iconSize: [25, 41], shadowSize: [41, 41], iconAnchor: [12, 41],
});

async function consultar(url, parametros) {
    const respuesta = await fetch(`${url}?${new URLSearchParams(parametros)}`, {
        headers: { Accept: 'application/json' },
        signal: AbortSignal.timeout(8000),
    });
    if (!respuesta.ok) {
        throw new Error('No se pudo consultar la ubicación');
    }
    return respuesta.json();
}

export function prepararMapaAlmacen(seccion) {
    const panel = seccion.querySelector('details');
    const direccion = seccion.querySelector('[name="ubicacion"]');
    const latitud = seccion.querySelector('[name="latitud"]');
    const longitud = seccion.querySelector('[name="longitud"]');
    const busqueda = seccion.querySelector('input[type="search"]');
    const botonBuscar = seccion.querySelector('[data-buscar-lugar]');
    const resultados = seccion.querySelector('[data-resultados]');
    const aviso = seccion.querySelector('[data-estado]');
    const botonConfirmar = seccion.querySelector('[data-confirmar-punto]');
    const botonQuitar = seccion.querySelector('[data-quitar-punto]');
    const confirmado = seccion.querySelector('[data-punto-guardado]');
    const mapa = map(seccion.querySelector('[data-mapa]'), { scrollWheelZoom: false });
    const teselas = tileLayer(panel.dataset.teselas, {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
    }).addTo(mapa);

    let marcador;
    let seleccion;
    let revision = 0;

    function mostrarMarcador(punto) {
        if (marcador) {
            marcador.setLatLng(punto);
            return;
        }
        marcador = marker(punto, { icon: icono, draggable: true, alt: 'Ubicación del almacén' }).addTo(mapa);
        marcador.on('dragend', () => elegirPunto(marcador.getLatLng()));
    }

    function elegirPunto(punto, sugerencia = '') {
        revision++;
        seleccion = { punto, sugerencia };
        mostrarMarcador(punto);
        botonConfirmar.disabled = false;
        direccion.setCustomValidity('Confirma el punto del mapa o cierra el selector antes de guardar.');
        aviso.textContent = sugerencia || 'Punto seleccionado. Puedes ajustar el marcador y confirmar.';
    }

    function restaurarPunto() {
        revision++;
        seleccion = null;
        direccion.setCustomValidity('');
        botonConfirmar.disabled = true;
        if (latitud.value !== '' && longitud.value !== '') {
            mostrarMarcador([Number(latitud.value), Number(longitud.value)]);
        } else {
            marcador?.remove();
            marcador = null;
        }
    }

    restaurarPunto();
    mapa.setView(marcador?.getLatLng() ?? centroInicial, marcador ? 17 : 12);
    requestAnimationFrame(() => mapa.invalidateSize({ pan: false }));
    panel.addEventListener('toggle', () => {
        if (panel.open) {
            mapa.invalidateSize({ pan: false });
            aviso.textContent = 'Toca el mapa o arrastra el marcador hasta la entrada.';
        } else {
            restaurarPunto();
        }
    });
    teselas.on('tileerror', () => {
        aviso.textContent = 'No se pudo cargar parte del mapa. Puedes escribir la dirección o volver a intentarlo.';
    });
    mapa.on('click', ({ latlng }) => elegirPunto(latlng));
    seccion.querySelector('[data-marcar-centro]').addEventListener('click', () => elegirPunto(mapa.getCenter()));

    async function buscar() {
        const q = busqueda.value.trim();
        if (botonBuscar.disabled || q.length < 3) {
            if (q.length < 3) aviso.textContent = 'Escribe al menos tres caracteres para buscar.';
            return;
        }

        botonBuscar.disabled = true;
        resultados.replaceChildren();
        aviso.textContent = 'Buscando lugares…';
        try {
            const lugares = await consultar(panel.dataset.buscar, { q });
            for (const lugar of lugares) {
                const fila = document.createElement('li');
                const opcion = document.createElement('button');
                opcion.type = 'button';
                opcion.className = 'w-full rounded-md border border-slate-200 px-3 py-2 text-left text-sm hover:bg-slate-50';
                opcion.textContent = lugar.direccion;
                opcion.addEventListener('click', () => {
                    const punto = { lat: lugar.lat, lng: lugar.lon };
                    resultados.replaceChildren();
                    mapa.setView(punto, 16);
                    elegirPunto(punto, lugar.direccion);
                    botonConfirmar.focus();
                });
                fila.append(opcion);
                resultados.append(fila);
            }
            aviso.textContent = lugares.length
                ? 'Elige un resultado y ajusta el marcador si hace falta.'
                : 'No encontramos ese lugar. Prueba con la zona o marca el punto en el mapa.';
        } catch {
            aviso.textContent = 'El buscador no está disponible. Puedes marcar el punto y escribir la referencia.';
        } finally {
            botonBuscar.disabled = false;
        }
    }

    botonBuscar.addEventListener('click', buscar);
    busqueda.addEventListener('keydown', (evento) => {
        if (evento.key === 'Enter') {
            evento.preventDefault();
            buscar();
        }
    });

    botonConfirmar.addEventListener('click', async () => {
        if (!seleccion) return;
        const actual = revision;
        const { punto, sugerencia } = seleccion;
        const lat = punto.lat.toFixed(6);
        const lon = mapa.wrapLatLng(punto).lng.toFixed(6);
        let etiqueta = sugerencia;
        botonConfirmar.disabled = true;

        if (!etiqueta) {
            aviso.textContent = 'Buscando una dirección cercana…';
            try {
                const lugares = await consultar(panel.dataset.direccion, { lat, lon });
                etiqueta = lugares[0]?.direccion ?? '';
            } catch {
                // La ubicación sigue siendo utilizable con una referencia escrita.
            }
        }
        if (actual !== revision) return;

        latitud.value = lat;
        longitud.value = lon;
        if (etiqueta) direccion.value = etiqueta;
        direccion.required = true;
        direccion.setCustomValidity('');
        mostrarEstadoPunto(true);
        seleccion = null;
        aviso.textContent = etiqueta
            ? 'Punto confirmado. Revisa la dirección y añade una referencia si hace falta.'
            : 'Punto confirmado. Escribe o revisa la referencia de la entrada.';
        direccion.focus({ preventScroll: true });
    });

    function mostrarEstadoPunto(tienePunto) {
        confirmado.hidden = !tienePunto;
        botonQuitar.hidden = !tienePunto;
    }

    botonQuitar.addEventListener('click', () => {
        latitud.value = '';
        longitud.value = '';
        direccion.required = false;
        mostrarEstadoPunto(false);
        restaurarPunto();
        aviso.textContent = 'Quitaste el punto del mapa. Puedes conservar la dirección escrita.';
    });
}

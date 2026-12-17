import './bootstrap';
import './confirmacion-sensible';
import './escaner-codigo-barras';
import 'flowbite';
import Swal from 'sweetalert2';

import Chart from 'chart.js/auto';
window.Chart = Chart;
window.Swal = Swal;

document.addEventListener('DOMContentLoaded', () => {
    const ubicacion = document.querySelector('[data-ubicacion-almacen]');
    if (ubicacion) {
        const panel = ubicacion.querySelector('details');
        panel.addEventListener('toggle', async () => {
            try {
                const { prepararMapaAlmacen } = await import('./ubicacion-almacen');
                prepararMapaAlmacen(ubicacion);
            } catch {
                ubicacion.querySelector('[data-estado]').textContent =
                    'El mapa no está disponible. Puedes guardar la dirección o referencia escrita.';
            }
        }, { once: true });
    }

    if (document.body.dataset.reverbKey) {
        import('./tiempo-real').then(({ conectarPanel }) => conectarPanel(document.body.dataset));
    }
});

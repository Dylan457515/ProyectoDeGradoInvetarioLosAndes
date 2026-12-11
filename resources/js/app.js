import './bootstrap';
import './confirmacion-sensible';
import './escaner-codigo-barras';
import 'flowbite';
import Swal from 'sweetalert2';

import Chart from 'chart.js/auto';
window.Chart = Chart;
window.Swal = Swal;

document.addEventListener('DOMContentLoaded', () => {
    if (document.body.dataset.reverbKey) {
        import('./tiempo-real').then(({ conectarPanel }) => conectarPanel(document.body.dataset));
    }
});

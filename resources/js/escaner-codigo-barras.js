const campo = document.querySelector('[data-campo-codigo-barras]');

if (campo) {
    const entrada = campo.querySelector('[name="codigo_barras"]');
    const abrir = campo.querySelector('[data-abrir-escaner]');
    const estadoCampo = campo.querySelector('[data-estado-codigo]');
    const dialogo = campo.querySelector('[data-escaner]');
    const estado = dialogo.querySelector('[data-estado-escaner]');
    const video = dialogo.querySelector('[data-vista-camara]');
    const resultado = dialogo.querySelector('[data-resultado-escaner]');
    const codigoLeido = dialogo.querySelector('[data-codigo-leido]');
    const repetir = dialogo.querySelector('[data-repetir-escaneo]');
    const usar = dialogo.querySelector('[data-usar-codigo]');
    let sesion;

    function detenerCamara() {
        clearTimeout(sesion?.temporizador);
        sesion?.flujo?.getTracks().forEach(pista => pista.stop());
        sesion = undefined;
        video.srcObject = null;
        video.hidden = true;
    }

    async function escanear() {
        detenerCamara();
        resultado.hidden = repetir.hidden = usar.hidden = true;
        codigoLeido.textContent = '';
        estado.textContent = 'Esperando permiso para usar la cámara…';
        const intento = {};
        sesion = intento;

        try {
            const flujo = await navigator.mediaDevices.getUserMedia({
                audio: false,
                video: { facingMode: { ideal: 'environment' } },
            });
            if (sesion !== intento) {
                flujo.getTracks().forEach(pista => pista.stop());
                return;
            }
            intento.flujo = flujo;

            const { BrowserMultiFormatOneDReader } = await import('@zxing/browser');
            if (sesion !== intento) return;

            video.srcObject = flujo;
            video.hidden = false;
            await video.play();
            if (sesion !== intento) return;

            const lector = new BrowserMultiFormatOneDReader();
            const imagen = document.createElement('canvas');
            imagen.width = Math.min(video.videoWidth, 960);
            imagen.height = Math.round(video.videoHeight * imagen.width / video.videoWidth);
            const contexto = imagen.getContext('2d', { willReadFrequently: true });
            estado.textContent = 'Apunta la cámara a un solo código de barras.';

            function leerImagen() {
                contexto.drawImage(video, 0, 0, imagen.width, imagen.height);
                let codigo;
                try {
                    codigo = lector.decodeFromCanvas(imagen).getText();
                } catch {
                    // La mayoría de las imágenes todavía no contienen un código legible.
                }

                if (codigo && codigo.length <= 255) {
                    detenerCamara();
                    codigoLeido.textContent = codigo;
                    resultado.hidden = repetir.hidden = usar.hidden = false;
                    estado.textContent = 'Compara este número con el impreso en el producto antes de confirmarlo.';
                    usar.focus();
                    return;
                }

                intento.temporizador = setTimeout(leerImagen, 200);
            }

            leerImagen();
        } catch (error) {
            if (sesion !== intento) return;
            detenerCamara();
            estado.textContent = error.name === 'NotAllowedError'
                ? 'Permite el acceso a la cámara o ingresa el código a mano.'
                : 'No se pudo usar la cámara. Puedes volver a intentar o ingresar el código a mano.';
            repetir.hidden = false;
        }
    }

    abrir.hidden = false;
    abrir.addEventListener('click', () => {
        if (!navigator.mediaDevices?.getUserMedia || typeof dialogo.showModal !== 'function') {
            estadoCampo.textContent = 'La cámara no está disponible en este navegador. Ingresa el código a mano.';
            estadoCampo.hidden = false;
            return;
        }
        estadoCampo.hidden = true;
        dialogo.showModal();
        escanear();
    });
    repetir.addEventListener('click', escanear);
    campo.querySelector('[data-cerrar-escaner]').addEventListener('click', () => dialogo.close());
    usar.addEventListener('click', () => {
        entrada.value = codigoLeido.textContent;
        entrada.dispatchEvent(new Event('input', { bubbles: true }));
        dialogo.close();
        estadoCampo.textContent = 'Código confirmado. Guarda el producto para registrarlo.';
        estadoCampo.hidden = false;
        entrada.focus();
    });
    entrada.addEventListener('input', () => { estadoCampo.hidden = true; });
    dialogo.addEventListener('close', () => {
        if (!dialogo.open) detenerCamara();
    });
    window.addEventListener('pagehide', () => {
        detenerCamara();
        if (dialogo.open) dialogo.close();
    });
}

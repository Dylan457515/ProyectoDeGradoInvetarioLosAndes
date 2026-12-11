const dialogo = document.querySelector('[data-confirmacion-dialogo]');
const menu = document.querySelector('[data-menu-panel]');
const campana = document.querySelector('[data-campana-segura]');

for (const desplegable of document.querySelectorAll('[data-menu-cuenta], [data-campana-segura]')) {
    document.addEventListener('click', evento => {
        if (desplegable.open && !desplegable.contains(evento.target)) desplegable.open = false;
    });
    document.addEventListener('keydown', evento => {
        if (evento.key === 'Escape' && desplegable.open && !document.querySelector('dialog[open]')) {
            desplegable.open = false;
            desplegable.querySelector('summary').focus();
        }
    });
}

const formularioAvisos = campana?.querySelector('[data-leer-todos]');
if (formularioAvisos) {
    formularioAvisos.addEventListener('submit', async evento => {
        evento.preventDefault();
        const boton = formularioAvisos.querySelector('button');
        if (boton.disabled) return;
        boton.disabled = true;
        const error = campana.querySelector('[data-error-avisos]');
        error.hidden = true;

        try {
            const respuesta = await fetch(formularioAvisos.action, {
                method: 'POST', body: new FormData(formularioAvisos), credentials: 'same-origin', redirect: 'error',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (respuesta.status !== 204) throw new Error();
            for (const aviso of campana.querySelectorAll('[data-aviso-no-leido]')) {
                aviso.classList.remove('bg-blue-50');
            }
            campana.querySelector('[data-contador-avisos]')?.remove();
            formularioAvisos.remove();
            campana.querySelector('summary').focus();
        } catch {
            error.textContent = 'No se pudieron marcar las notificaciones. Vuelve a intentarlo.';
            error.hidden = false;
            boton.disabled = false;
        }
    });
}

document.addEventListener('click', evento => {
    const boton = evento.target.closest('[data-mostrar-clave]');
    if (!boton) return;
    const campo = document.getElementById(boton.getAttribute('aria-controls'));
    if (!campo) return;
    const visible = campo.type === 'password';
    campo.type = visible ? 'text' : 'password';
    boton.textContent = visible ? 'Ocultar' : 'Mostrar';
});

document.addEventListener('submit', evento => {
    for (const boton of evento.target.querySelectorAll('[data-mostrar-clave]')) {
        const campo = document.getElementById(boton.getAttribute('aria-controls'));
        if (campo) campo.type = 'password';
        boton.textContent = 'Mostrar';
    }
}, true);

if (menu) {
    const lateral = document.getElementById(menu.getAttribute('aria-controls'));
    const fondo = document.querySelector('[data-fondo-menu-panel]');
    const compacto = window.matchMedia('(max-width: 639.98px)');

    function mostrarMenu(abierto) {
        menu.setAttribute('aria-expanded', String(abierto));
        lateral.classList.toggle('-translate-x-full', !abierto);
        lateral.inert = compacto.matches && !abierto;
        fondo.hidden = !abierto;
        document.body.classList.toggle('menu-panel-abierto', abierto);
    }

    function cerrarMenu() {
        mostrarMenu(false);
        menu.focus();
    }

    mostrarMenu(false);
    menu.addEventListener('click', () => mostrarMenu(menu.getAttribute('aria-expanded') === 'false'));
    fondo.addEventListener('click', cerrarMenu);
    compacto.addEventListener('change', () => mostrarMenu(false));
    window.addEventListener('pagehide', () => mostrarMenu(false));
    document.addEventListener('keydown', evento => {
        if (evento.key === 'Escape' && menu.getAttribute('aria-expanded') === 'true' && !dialogo?.open) {
            cerrarMenu();
        }
    });
}

if (dialogo && typeof dialogo.showModal === 'function') {
    const formulario = dialogo.querySelector('[data-confirmacion-formulario]');
    const clave = formulario.elements.password;
    const mostrar = dialogo.querySelector('#confirmacion-contrasena-mostrar');
    const cancelar = dialogo.querySelector('#confirmacion-contrasena-cancelar');
    const error = dialogo.querySelector('#confirmacion-contrasena-error');
    const confirmar = formulario.querySelector('button[type="submit"]:not([form])');
    const peticion = {
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin', redirect: 'error',
    };

    function mostrarClave(visible) {
        clave.type = visible ? 'text' : 'password';
        mostrar.textContent = visible ? 'Ocultar' : 'Mostrar';
    }

    mostrar.hidden = false;
    mostrar.addEventListener('click', () => mostrarClave(clave.type === 'password'));
    dialogo.addEventListener('cancel', evento => {
        evento.preventDefault();
        cancelar?.click();
    });

    if (dialogo.dataset.estado) {
        const operacion = document.querySelector('[data-confirmacion-operacion]');
        let pendiente;
        let reenviando;
        let comprobandoClave;

        function mostrarError(mensaje, errorClave = false) {
            error.textContent = mensaje;
            error.hidden = !mensaje;
            if (errorClave) {
                clave.setAttribute('aria-invalid', 'true');
                clave.setAttribute('aria-describedby', error.id);
            } else {
                clave.removeAttribute('aria-invalid');
                clave.removeAttribute('aria-describedby');
            }
        }

        async function verificar(continuar, origen) {
            if (pendiente) return;
            pendiente = { continuar, origen };
            try {
                const respuesta = await fetch(dialogo.dataset.estado, { ...peticion, cache: 'no-store' });
                if (!respuesta.ok) throw new Error();
                if ((await respuesta.json()).vigente) {
                    pendiente = undefined;
                    continuar();
                    return;
                }
                mostrarError('');
            } catch {
                mostrarError('No se pudo verificar la sesión. Si el problema continúa, vuelve a iniciar sesión.');
            }
            dialogo.showModal();
            clave.focus();
        }

        document.addEventListener('click', evento => {
            if (evento.defaultPrevented || evento.button !== 0 || evento.ctrlKey || evento.metaKey || evento.shiftKey || evento.altKey) return;
            const enlace = evento.target.closest('a[data-confirmacion-sensible]');
            if (!enlace || enlace.target || enlace.origin !== location.origin) return;
            evento.preventDefault();
            verificar(() => {
                if (!enlace.hasAttribute('data-confirmacion-en-pagina')) location.assign(enlace.href);
            }, enlace);
        });

        document.addEventListener('submit', async evento => {
            const form = evento.target;
            const boton = evento.submitter;
            const mensaje = operacion && (boton?.dataset.confirmarOperacion ?? form.dataset.confirmarOperacion);
            const requiereClave = form.hasAttribute('data-confirmacion-sensible');
            if ((!requiereClave && !mensaje) || form === reenviando || evento.defaultPrevented) return;
            evento.preventDefault();
            evento.stopImmediatePropagation();
            if (pendiente || operacion?.open) return;
            if (mensaje) {
                operacion.querySelector('#confirmar-operacion-detalle').textContent = mensaje;
                operacion.returnValue = '';
                operacion.showModal();
                await new Promise(resolver => operacion.addEventListener('close', resolver, { once: true }));
                if (operacion.returnValue !== 'confirmar') return;
            }
            const continuar = () => {
                if (!form.isConnected) return;
                reenviando = form;
                try {
                    form.requestSubmit(boton?.form === form ? boton : undefined);
                } finally {
                    reenviando = undefined;
                }
            };
            if (requiereClave) {
                verificar(continuar, boton ?? document.activeElement);
            } else {
                continuar();
            }
        }, true);

        formulario.addEventListener('submit', async evento => {
            evento.preventDefault();
            if (!pendiente || comprobandoClave) return;
            const accion = pendiente;
            const solicitud = new AbortController();
            comprobandoClave = solicitud;
            confirmar.disabled = true;
            mostrarError('');
            try {
                const respuesta = await fetch(formulario.action, {
                    ...peticion, method: 'POST', body: new FormData(formulario), signal: solicitud.signal,
                });
                if (pendiente !== accion || !dialogo.open) return;
                if (respuesta.status === 201) {
                    dialogo.close();
                    accion.continuar();
                    return;
                }
                if (respuesta.status === 422) {
                    clave.value = '';
                    mostrarError('La contraseña no coincide. Inténtalo de nuevo.', true);
                } else if (respuesta.status === 429) {
                    mostrarError('Demasiados intentos. Espera un minuto antes de volver a intentarlo.');
                } else {
                    mostrarError('No se pudo confirmar tu sesión. Vuelve a iniciar sesión si el problema continúa.');
                }
            } catch {
                if (!solicitud.signal.aborted) mostrarError('No se pudo conectar. Inténtalo de nuevo.');
            } finally {
                if (comprobandoClave === solicitud) {
                    comprobandoClave = undefined;
                    confirmar.disabled = false;
                    if (dialogo.open) clave.focus();
                }
            }
        });

        cancelar.addEventListener('click', () => dialogo.close());
        dialogo.addEventListener('close', () => {
            comprobandoClave?.abort();
            formulario.reset();
            mostrarClave(false);
            mostrarError('');
            pendiente?.origen?.focus();
            pendiente = undefined;
        });
    } else {
        dialogo.removeAttribute('open');
        dialogo.showModal();
    }
}

// Diálogos «Nuevo cliente» y «Nueva dirección» dentro de otros formularios.
// Envían JSON a /clientes y /direcciones (misma validación que sus pantallas)
// y dejan elegido lo que se creó.
import { elegir } from './buscador';

const token = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

function limpiarErrores(form) {
    form.querySelectorAll('[data-error-de]').forEach(p => { p.hidden = true; p.textContent = ''; });
    form.querySelectorAll('[aria-invalid]').forEach(campo => campo.removeAttribute('aria-invalid'));
    const general = form.querySelector('[data-error-general]');
    general.hidden = true;
}

/** Muestra cada error junto a su campo; devuelve los que no tienen campo. */
function mostrarErrores(form, errores, ignorar = []) {
    const sueltos = [];
    for (const [clave, mensajes] of Object.entries(errores)) {
        if (ignorar.includes(clave)) continue;
        const base = clave.split('.')[0];
        const p = form.querySelector(`[data-error-de="${base}"]`);
        if (p && !p.parentElement.closest('[hidden]')) {
            p.textContent = mensajes[0];
            p.hidden = false;
            p.closest('div')?.querySelector('input')?.setAttribute('aria-invalid', 'true');
        } else {
            sueltos.push(mensajes[0]);
        }
    }
    if (sueltos.length) {
        const general = form.querySelector('[data-error-general]');
        general.textContent = sueltos.join(' ');
        general.hidden = false;
    }
    form.querySelector('[aria-invalid="true"]')?.focus();
}

async function enviar(form, datos) {
    const respuesta = await fetch(form.dataset.url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { Accept: 'application/json', 'X-CSRF-TOKEN': token(), 'X-Requested-With': 'XMLHttpRequest' },
        body: datos,
    });
    if (respuesta.status === 401 || respuesta.status === 419) throw new Error('La sesión expiró. Recargue la página.');
    if (respuesta.status === 403) throw new Error('Su rol no puede registrar esto.');
    const cuerpo = await respuesta.json().catch(() => ({}));
    if (respuesta.status === 422) return { errores: cuerpo.errors ?? {} };
    if (!respuesta.ok) throw new Error('No se pudo guardar. Intente de nuevo.');
    return { data: cuerpo.data };
}

function prepararDialogo(dialogo, { alAbrir, alEnviar }) {
    const form = dialogo.querySelector('form');
    let destino = null;
    let ocupado = false;
    dialogo.querySelectorAll('[data-cerrar]').forEach(b => b.addEventListener('click', () => dialogo.close()));
    dialogo.addEventListener('close', () => destino?.focus?.());

    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (ocupado) return;
        ocupado = true;
        const boton = form.querySelector('[type=submit]');
        boton.disabled = true;
        limpiarErrores(form);
        try {
            await alEnviar(form, destino);
        } catch (error) {
            const general = form.querySelector('[data-error-general]');
            general.textContent = error.message;
            general.hidden = false;
        } finally {
            ocupado = false;
            boton.disabled = false;
        }
    });

    return boton => {
        destino = boton;
        form.reset();
        limpiarErrores(form);
        alAbrir?.(form, boton);
        dialogo.showModal();
        form.querySelector('input:not([type=hidden]):not([type=radio]):not([disabled])')?.focus();
    };
}

function iniciarDialogoCliente(dialogo) {
    const form = dialogo.querySelector('form');
    const confirmar = form.querySelector('[data-confirmar]');
    const check = form.querySelector('[data-confirmar-check]');
    let caja = null;

    // Solo se envían los campos del tipo elegido.
    function mostrarTipo() {
        const tipo = form.tipo.value;
        form.querySelectorAll('[data-solo]').forEach(bloque => {
            const visible = bloque.dataset.solo === tipo;
            bloque.hidden = !visible;
            bloque.querySelectorAll('input').forEach(campo => { campo.disabled = !visible; });
        });
        confirmar.hidden = true;
        check.checked = false;
    }
    form.querySelectorAll('[name=tipo]').forEach(r => r.addEventListener('change', mostrarTipo));
    // Si cambia el documento, la confirmación anterior ya no vale.
    form.addEventListener('input', event => {
        if (['dni', 'rtn'].includes(event.target.name)) { confirmar.hidden = true; check.checked = false; }
    });

    const abrir = prepararDialogo(dialogo, {
        alAbrir: (f, boton) => {
            caja = document.getElementById(boton.dataset.nuevoCliente)?.closest('[data-buscador]');
            mostrarTipo();
        },
        alEnviar: async () => {
            const datos = new FormData(form);
            const campo = form.tipo.value === 'natural' ? 'dni' : 'rtn';
            if (check.checked) datos.set(`confirmar_${campo}`, datos.get(campo) ?? '');
            const { data, errores } = await enviar(form, datos);
            if (errores) {
                const aviso = errores[`confirmar_${campo}`];
                if (aviso) {
                    form.querySelector('[data-confirmar-texto]').textContent = aviso[0];
                    confirmar.hidden = false;
                    check.checked = false;
                    check.focus();
                }
                mostrarErrores(form, errores, ['confirmar_dni', 'confirmar_rtn', ...(aviso ? [campo] : [])]);
                return;
            }
            dialogo.close();
            if (caja) elegir(caja, { id: data.id, texto: data.nombre, detalle: data.documento, datos: {} });
        },
    });
    document.addEventListener('click', event => {
        const boton = event.target instanceof Element ? event.target.closest('[data-nuevo-cliente]') : null;
        if (boton) abrir(boton);
    });
}

function iniciarDialogoDireccion(dialogo) {
    const form = dialogo.querySelector('form');
    let pedido = null;
    const abrir = prepararDialogo(dialogo, {
        alAbrir: (f, boton) => {
            pedido = boton.closest('form');
            form.cliente_id.value = pedido.querySelector('[name=cliente_id]')?.value ?? '';
        },
        alEnviar: async () => {
            const { data, errores } = await enviar(form, new FormData(form));
            if (errores) return mostrarErrores(form, errores);
            dialogo.close();
            pedido.dispatchEvent(new CustomEvent('direccion-creada', { detail: { id: data.id, texto: data.texto } }));
        },
    });
    document.addEventListener('click', event => {
        const boton = event.target instanceof Element ? event.target.closest('[data-nueva-direccion]') : null;
        if (boton && !boton.disabled) abrir(boton);
    });
}

/**
 * Marca y categoría desde el formulario de producto: [data-nuevo="marca"] abre el diálogo y lo creado queda elegido
 * (la marca en su buscador; la categoría como opción nueva de la lista, que también pide el código siguiente).
 */
function iniciarDialogoRapido(dialogo) {
    const form = dialogo.querySelector('form');
    const tipo = dialogo.dataset.dialogoRapido;
    let destino = null;
    const abrir = prepararDialogo(dialogo, {
        alAbrir: (f, boton) => { destino = document.getElementById(boton.dataset.destino); },
        alEnviar: async () => {
            const { data, errores } = await enviar(form, new FormData(form));
            if (errores) return mostrarErrores(form, errores);
            dialogo.close();
            if (!destino) return;
            if (destino.tagName === 'SELECT') {
                destino.add(new Option(data.texto, data.id, true, true));
                destino.dispatchEvent(new Event('change', { bubbles: true }));
            } else {
                elegir(destino.closest('[data-buscador]'), data);
            }
        },
    });
    document.addEventListener('click', event => {
        const boton = event.target instanceof Element ? event.target.closest(`[data-nuevo="${tipo}"]`) : null;
        if (boton) abrir(boton);
    });
}

export function iniciarDialogos() {
    document.querySelectorAll('[data-dialogo-rapido]').forEach(iniciarDialogoRapido);
    const cliente = document.querySelector('[data-dialogo-cliente]');
    const direccion = document.querySelector('[data-dialogo-direccion]');
    if (cliente) iniciarDialogoCliente(cliente);
    if (direccion) iniciarDialogoDireccion(direccion);
}

// <x-seleccion-lista>: varios elegidos desde una lista desplegable. Al elegir una opción se agrega como
// etiqueta (con su campo oculto name[]) y la lista vuelve a «Agregar…». Respeta el máximo y, con
// data-grupo, deja elegir solo opciones del mismo grupo (una ruta va a una sola ciudad).
// ruta-form.js llama a reemplazarOpciones() cuando cambia la fecha.

const CLASE_CHIP = 'inline-flex min-h-9 items-center gap-1 rounded-full border border-linea bg-superficie-2 py-1 pr-1 pl-3 text-sm';
const CLASE_QUITAR = 'grid size-7 cursor-pointer place-items-center rounded-full text-tinta-suave transition-colors hover:bg-red-50 hover:text-red-700 focus-visible:outline-2 focus-visible:outline-marca';
const ICONO_CERRAR = '<svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 18 18 6M6 6l12 12"/></svg>';

const partes = caja => ({
    select: caja.querySelector('[data-seleccion-opciones]'),
    lista: caja.querySelector('[data-seleccion-elegidos]'),
    vacio: caja.querySelector('[data-seleccion-vacio]'),
});
const chips = caja => [...caja.querySelectorAll('[data-seleccion-item]')];

/** Habilita solo lo elegible: no ocupado, no elegido, bajo el máximo y, con grupo, del mismo grupo. */
function refrescar(caja) {
    const { select, vacio } = partes(caja);
    const elegidos = chips(caja);
    const ids = new Set(elegidos.map(li => li.dataset.id));
    const maximo = Number(caja.dataset.maximo || 0);
    const lleno = maximo > 0 && elegidos.length >= maximo;
    const grupo = caja.dataset.grupo !== undefined ? elegidos[0]?.dataset.grupo : undefined;
    for (const opcion of [...select.options].slice(1)) {
        const otroGrupo = grupo !== undefined && opcion.dataset.grupo !== grupo;
        opcion.disabled = lleno || ids.has(opcion.value) || 'ocupado' in opcion.dataset || otroGrupo;
    }
    select.options[0].textContent = lleno ? `Máximo ${maximo}` : (select.dataset.placeholder ??= select.options[0].textContent);
    vacio.hidden = elegidos.length > 0;
}

function agregar(caja, opcion) {
    const { lista } = partes(caja);
    const texto = opcion.dataset.texto ?? opcion.textContent;
    const li = Object.assign(document.createElement('li'), { className: CLASE_CHIP });
    li.dataset.seleccionItem = '';
    li.dataset.id = opcion.value;
    li.dataset.grupo = opcion.dataset.grupo ?? '';
    const oculto = Object.assign(document.createElement('input'), { type: 'hidden', name: caja.dataset.name, value: opcion.value });
    const nombre = Object.assign(document.createElement('span'), { textContent: texto });
    const quitar = Object.assign(document.createElement('button'), { type: 'button', className: CLASE_QUITAR, innerHTML: ICONO_CERRAR });
    quitar.dataset.seleccionQuitar = '';
    quitar.setAttribute('aria-label', `Quitar ${texto}`);
    li.append(oculto, nombre, quitar);
    lista.append(li);
}

/**
 * Cambia las opciones (p. ej. libres en otra fecha). Las etiquetas se conservan; las que quedaron ocupadas
 * se marcan para que se vea el choque (el servidor lo rechaza al guardar). Devuelve sus nombres.
 */
export function reemplazarOpciones(caja, items) {
    const { select } = partes(caja);
    const placeholder = select.dataset.placeholder ?? select.options[0].textContent;
    // Solo se ofrecen los libres; uno ya elegido y ocupado se queda como etiqueta y se marca abajo.
    select.replaceChildren(new Option(placeholder, ''), ...items.filter(item => !item.ocupado).map(item => {
        const opcion = new Option(item.texto + (item.detalle ? ` · ${item.detalle}` : ''), item.id);
        opcion.dataset.texto = item.texto;
        opcion.dataset.grupo = item.grupo ?? '';
        return opcion;
    }));
    const porId = new Map(items.map(item => [String(item.id), item]));
    const chocan = [];
    for (const li of chips(caja)) {
        const ocupado = porId.get(li.dataset.id)?.ocupado;
        li.classList.toggle('border-red-300', Boolean(ocupado));
        li.classList.toggle('bg-red-50', Boolean(ocupado));
        li.title = ocupado ? `Ocupado en ${ocupado}` : '';
        if (ocupado) chocan.push(li.querySelector('span').textContent);
    }
    refrescar(caja);
    return chocan;
}

export function iniciarSeleccionLista(caja) {
    const { select } = partes(caja);
    select.dataset.placeholder = select.options[0].textContent;

    select.addEventListener('change', () => {
        const opcion = select.selectedOptions[0];
        if (!opcion?.value) return;
        agregar(caja, opcion);
        select.value = '';
        refrescar(caja);
    });

    caja.addEventListener('click', event => {
        const boton = event.target instanceof Element ? event.target.closest('[data-seleccion-quitar]') : null;
        if (!boton) return;
        boton.closest('[data-seleccion-item]').remove();
        refrescar(caja);
        select.focus();
    });

    refrescar(caja);
}

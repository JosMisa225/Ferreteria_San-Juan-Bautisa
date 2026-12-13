// Buscadores de los formularios (<x-buscador>): al escribir consultan al
// servidor (/buscar/...) y al elegir guardan el id en el campo oculto.
// Funcionan también en filas agregadas después, porque escuchan en el documento.
const estados = new WeakMap();

function estado(caja) {
    if (!estados.has(caja)) estados.set(caja, { timer: null, control: null, turno: 0, resultados: [], activo: -1 });
    return estados.get(caja);
}

const partes = caja => ({
    oculto: caja.querySelector('input[type=hidden]'),
    texto: caja.querySelector('[data-buscador-texto]'),
    lista: caja.querySelector('[data-buscador-lista]'),
    detalle: caja.querySelector('[data-buscador-detalle]'),
});

function avisarCambio(oculto) {
    oculto.dispatchEvent(new Event('change', { bubbles: true }));
}

/** Elige un resultado ({id, texto, detalle, datos}) o lo quita con null. */
export function elegir(caja, item) {
    const { oculto, texto, detalle } = partes(caja);
    for (const clave of (caja.dataset.claves ?? '').split(',').filter(Boolean)) delete oculto.dataset[clave];
    const datos = item?.datos ?? {};
    for (const [clave, valor] of Object.entries(datos)) oculto.dataset[clave] = valor ?? '';
    caja.dataset.claves = Object.keys(datos).join(',');
    oculto.value = item?.id ?? '';
    if (item) texto.value = item.texto;
    detalle.textContent = item?.detalle ?? '';
    texto.removeAttribute('aria-invalid');
    cerrar(caja);
    avisarCambio(oculto);
}

function cerrar(caja) {
    const { texto, lista } = partes(caja);
    lista.hidden = true;
    texto.setAttribute('aria-expanded', 'false');
    texto.removeAttribute('aria-activedescendant');
    estado(caja).activo = -1;
}

function ubicar(caja) {
    // La lista es fija para que no la recorten las tablas con desplazamiento.
    const { texto, lista } = partes(caja);
    const r = texto.getBoundingClientRect();
    const abajo = window.innerHeight - r.bottom;
    lista.style.left = `${r.left}px`;
    lista.style.width = `${Math.max(r.width, 260)}px`;
    if (abajo < 220 && r.top > abajo) {
        lista.style.top = '';
        lista.style.bottom = `${window.innerHeight - r.top + 4}px`;
    } else {
        lista.style.bottom = '';
        lista.style.top = `${r.bottom + 4}px`;
    }
}

function mostrar(caja, mensaje) {
    const { texto, lista } = partes(caja);
    const e = estado(caja);
    lista.replaceChildren();
    if (mensaje) {
        const li = document.createElement('li');
        li.className = 'px-3 py-2 text-tinta-suave';
        li.textContent = mensaje;
        lista.append(li);
    }
    e.resultados.forEach((item, i) => {
        const li = document.createElement('li');
        li.id = `${lista.id}-${i}`;
        li.setAttribute('role', 'option');
        li.dataset.indice = i;
        li.className = 'cursor-pointer px-3 py-2 hover:bg-slate-100 aria-selected:bg-slate-100';
        li.setAttribute('aria-selected', String(i === e.activo));
        const titulo = document.createElement('span');
        titulo.className = 'block font-medium';
        titulo.textContent = item.texto;
        li.append(titulo);
        if (item.detalle) {
            const extra = document.createElement('span');
            extra.className = 'block text-xs text-tinta-suave';
            extra.textContent = item.detalle;
            li.append(extra);
        }
        lista.append(li);
    });
    lista.hidden = false;
    texto.setAttribute('aria-expanded', 'true');
    ubicar(caja);
}

async function buscar(caja) {
    const { texto } = partes(caja);
    const e = estado(caja);
    e.control?.abort();
    const turno = ++e.turno;
    e.control = new AbortController();
    const url = new URL(caja.dataset.url, window.location.href);
    url.searchParams.set('q', texto.value.trim());
    // data-con: otro campo del formulario que acota la búsqueda (p. ej. proveedor_id).
    const otro = caja.dataset.con && caja.closest('form')?.querySelector(`[name="${caja.dataset.con}"]`);
    if (otro?.value) url.searchParams.set(caja.dataset.con, otro.value);
    e.resultados = [];
    mostrar(caja, 'Buscando…');
    try {
        const respuesta = await fetch(url, {
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            signal: e.control.signal,
        });
        if (turno !== e.turno) return;
        if (respuesta.status === 401 || respuesta.status === 419) throw new Error('La sesión expiró. Recargue la página.');
        if (!respuesta.ok) throw new Error('No se pudo buscar. Intente de nuevo.');
        const { data } = await respuesta.json();
        if (turno !== e.turno || document.activeElement !== texto) return;
        e.resultados = data;
        e.activo = data.length ? 0 : -1;
        mostrar(caja, data.length ? null : 'Sin resultados.');
        marcar(caja);
    } catch (error) {
        if (error.name !== 'AbortError' && turno === e.turno) mostrar(caja, error.message);
    }
}

function marcar(caja) {
    const { texto, lista } = partes(caja);
    const e = estado(caja);
    lista.querySelectorAll('[role=option]').forEach(li => {
        const activo = Number(li.dataset.indice) === e.activo;
        li.setAttribute('aria-selected', String(activo));
        if (activo) {
            li.scrollIntoView({ block: 'nearest' });
            texto.setAttribute('aria-activedescendant', li.id);
        }
    });
}

function programar(caja, espera = 250) {
    const e = estado(caja);
    clearTimeout(e.timer);
    e.timer = setTimeout(() => buscar(caja), espera);
}

const cajaDe = objetivo => objetivo instanceof Element && objetivo.matches('[data-buscador-texto]') ? objetivo.closest('[data-buscador]') : null;

document.addEventListener('input', event => {
    const caja = cajaDe(event.target);
    if (!caja) return;
    event.stopPropagation(); // el texto no es un filtro del formulario: el id va en el campo oculto
    const { oculto } = partes(caja);
    if (oculto.value !== '') {
        const texto = event.target.value;
        elegir(caja, null);
        event.target.value = texto;
    }
    programar(caja);
}, true);

document.addEventListener('focusin', event => {
    const caja = cajaDe(event.target);
    if (caja && partes(caja).oculto.value === '') programar(caja, 0);
});

document.addEventListener('focusout', event => {
    const caja = cajaDe(event.target);
    if (!caja) return;
    clearTimeout(estado(caja).timer);
    estado(caja).control?.abort();
    cerrar(caja);
});

document.addEventListener('keydown', event => {
    const caja = cajaDe(event.target);
    if (!caja) return;
    const e = estado(caja);
    const abierta = !partes(caja).lista.hidden;
    if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
        event.preventDefault();
        if (!abierta) return programar(caja, 0);
        if (!e.resultados.length) return;
        const paso = event.key === 'ArrowDown' ? 1 : -1;
        e.activo = (e.activo + paso + e.resultados.length) % e.resultados.length;
        marcar(caja);
    } else if (event.key === 'Enter' && abierta) {
        event.preventDefault(); // no enviar el formulario a medio elegir
        if (e.resultados[e.activo]) elegir(caja, e.resultados[e.activo]);
    } else if (event.key === 'Escape' && abierta) {
        event.preventDefault();
        cerrar(caja);
    }
});

// mousedown en la lista no debe quitar el foco del texto antes del clic.
document.addEventListener('mousedown', event => {
    if (event.target instanceof Element && event.target.closest('[data-buscador-lista]')) event.preventDefault();
});
document.addEventListener('click', event => {
    const li = event.target instanceof Element ? event.target.closest('[data-buscador-lista] [role=option]') : null;
    if (!li) return;
    const caja = li.closest('[data-buscador]');
    elegir(caja, estado(caja).resultados[Number(li.dataset.indice)]);
});

// Al desplazar la página la lista se reubica junto a su campo.
window.addEventListener('scroll', () => {
    document.querySelectorAll('[data-buscador-lista]:not([hidden])').forEach(lista => ubicar(lista.closest('[data-buscador]')));
}, true);
window.addEventListener('resize', () => {
    document.querySelectorAll('[data-buscador-lista]:not([hidden])').forEach(lista => ubicar(lista.closest('[data-buscador]')));
});

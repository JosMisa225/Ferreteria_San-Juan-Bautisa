// <x-seleccion-multiple>: al elegir un resultado del buscador se agrega como
// etiqueta (con su campo oculto name[]) y el buscador queda listo para otro.
import { elegir } from './buscador';

function actualizarVacio(caja) {
    caja.querySelector('[data-seleccion-vacio]').hidden = caja.querySelector('[data-seleccion-item]') !== null;
}

function agregar(caja, id, texto) {
    const lista = caja.querySelector('[data-seleccion-lista]');
    if (lista.querySelector(`input[value="${CSS.escape(id)}"]`)) return; // ya estaba
    const li = document.createElement('li');
    li.dataset.seleccionItem = '';
    li.className = 'inline-flex min-h-9 items-center gap-1 rounded-full border border-linea bg-superficie-2 py-1 pl-3 pr-1 text-sm';
    const oculto = Object.assign(document.createElement('input'), { type: 'hidden', name: caja.dataset.name, value: id });
    const nombre = Object.assign(document.createElement('span'), { textContent: texto });
    const quitar = document.createElement('button');
    quitar.type = 'button';
    quitar.dataset.seleccionQuitar = '';
    quitar.className = 'grid size-7 cursor-pointer place-items-center rounded-full text-tinta-suave transition-colors hover:bg-red-50 hover:text-red-700 focus-visible:outline-2 focus-visible:outline-marca';
    quitar.setAttribute('aria-label', `Quitar ${texto}`);
    quitar.innerHTML = '<svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 18 18 6M6 6l12 12"/></svg>';
    li.append(oculto, nombre, quitar);
    lista.append(li);
    actualizarVacio(caja);
}

export function iniciarSeleccionMultiple(caja) {
    const buscador = caja.querySelector('[data-buscador]');
    const texto = buscador.querySelector('[data-buscador-texto]');

    buscador.querySelector('input[type=hidden]').addEventListener('change', event => {
        const id = event.target.value;
        if (!id) return;
        agregar(caja, id, texto.value);
        elegir(buscador, null); // limpia para elegir otro
        texto.value = '';
        texto.focus();
    });

    caja.addEventListener('click', event => {
        const boton = event.target instanceof Element ? event.target.closest('[data-seleccion-quitar]') : null;
        if (!boton) return;
        boton.closest('[data-seleccion-item]').remove();
        actualizarVacio(caja);
        texto.focus();
    });
}

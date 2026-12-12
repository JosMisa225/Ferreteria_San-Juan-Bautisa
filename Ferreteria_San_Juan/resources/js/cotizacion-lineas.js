// Mejora progresiva del formulario de cotización: agregar/quitar líneas,
// proponer el precio del producto y calcular subtotales y total.
// Sin JavaScript el formulario funciona con las filas de reserva.
const lempiras = new Intl.NumberFormat('es-HN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

export function iniciarCotizacion(form) {
    const cuerpo = form.querySelector('[data-cuerpo-lineas]');
    const plantilla = form.querySelector('[data-plantilla-linea]');
    const totalCelda = form.querySelector('[data-total]');
    const agregar = form.querySelector('[data-agregar-linea]');
    if (!cuerpo || !plantilla || !totalCelda) return;

    let siguiente = cuerpo.querySelectorAll('[data-linea]').length;

    function recalcular() {
        let total = 0;
        for (const fila of cuerpo.querySelectorAll('[data-linea]')) {
            const cantidad = parseFloat(fila.querySelector('[data-cantidad]').value);
            const precio = parseFloat(fila.querySelector('[data-precio]').value);
            const celda = fila.querySelector('[data-subtotal]');
            if (Number.isFinite(cantidad) && Number.isFinite(precio)) {
                const subtotal = Math.round(cantidad * precio * 100) / 100;
                total += subtotal;
                celda.textContent = lempiras.format(subtotal);
            } else {
                celda.textContent = '—';
            }
        }
        totalCelda.textContent = 'L ' + lempiras.format(total);
    }

    function prepararFila(fila) {
        fila.querySelector('[data-quitar-linea]')?.classList.remove('hidden');
    }

    cuerpo.querySelectorAll('[data-linea]').forEach(prepararFila);

    cuerpo.addEventListener('change', event => {
        if (event.target.matches('[data-producto]')) {
            const opcion = event.target.selectedOptions[0];
            const precio = event.target.closest('[data-linea]').querySelector('[data-precio]');
            if (opcion?.dataset.precio && precio.value === '') precio.value = opcion.dataset.precio;
        }
        recalcular();
    });
    cuerpo.addEventListener('input', recalcular);

    cuerpo.addEventListener('click', event => {
        const boton = event.target.closest('[data-quitar-linea]');
        if (!boton) return;
        boton.closest('[data-linea]').remove();
        recalcular();
    });

    if (agregar) {
        agregar.classList.remove('hidden');
        agregar.addEventListener('click', () => {
            const html = plantilla.innerHTML.replaceAll('__INDICE__', String(siguiente++));
            cuerpo.insertAdjacentHTML('beforeend', html);
            const fila = cuerpo.lastElementChild;
            prepararFila(fila);
            fila.querySelector('[data-producto]')?.focus();
        });
    }

    recalcular();
}

// Mejora progresiva de los formularios con líneas de productos
// (cotizaciones, ventas y compras): agregar/quitar líneas, proponer o mostrar el
// precio del producto, avisar si falta existencia y calcular totales.
// Sin JavaScript los formularios funcionan con las filas de reserva.
const lempiras = new Intl.NumberFormat('es-HN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

export function iniciarLineas(form) {
    const cuerpo = form.querySelector('[data-cuerpo-lineas]');
    const plantilla = form.querySelector('[data-plantilla-linea]');
    const totalCelda = form.querySelector('[data-total]');
    const agregar = form.querySelector('[data-agregar-linea]');
    if (!cuerpo || !plantilla || !totalCelda) return;

    // Solo ventas: tasa de ISV que se suma al subtotal.
    const isv = form.dataset.isv ? parseFloat(form.dataset.isv) : null;
    // Después del mayor índice en uso: pueden quedar huecos si se quitaron filas.
    let siguiente = 1 + Math.max(-1, ...[...cuerpo.querySelectorAll('[data-producto]')].map(s => parseInt(s.name.match(/\d+/), 10)));

    // Cotización: precio editable (input). Venta: precio del producto (solo lectura).
    function precioDe(fila) {
        const entrada = fila.querySelector('input[data-precio]');
        if (entrada) return parseFloat(entrada.value);
        return parseFloat(fila.querySelector('[data-producto]').selectedOptions[0]?.dataset.precio);
    }

    function recalcular() {
        let suma = 0;
        for (const fila of cuerpo.querySelectorAll('[data-linea]')) {
            const opcion = fila.querySelector('[data-producto]').selectedOptions[0];
            const cantidad = parseFloat(fila.querySelector('[data-cantidad]').value);
            const precio = precioDe(fila);
            const textoPrecio = fila.querySelector('[data-precio-texto]');
            if (textoPrecio) textoPrecio.textContent = Number.isFinite(precio) ? lempiras.format(precio) : '—';

            const aviso = fila.querySelector('[data-aviso-existencia]');
            if (aviso) {
                const existencia = parseFloat(opcion?.dataset.existencia);
                const falta = Number.isFinite(existencia) && Number.isFinite(cantidad) && cantidad > existencia;
                aviso.textContent = falta ? `Solo hay ${existencia} en existencia.` : '';
                aviso.classList.toggle('hidden', !falta);
            }

            const celda = fila.querySelector('[data-subtotal]');
            if (Number.isFinite(cantidad) && Number.isFinite(precio)) {
                const subtotal = Math.round(cantidad * precio * 100) / 100;
                suma += subtotal;
                celda.textContent = lempiras.format(subtotal);
            } else {
                celda.textContent = '—';
            }
        }

        if (isv === null) {
            totalCelda.textContent = 'L ' + lempiras.format(suma);
            return;
        }
        const impuesto = Math.round(suma * isv * 100) / 100;
        form.querySelector('[data-total-subtotal]').textContent = 'L ' + lempiras.format(suma);
        form.querySelector('[data-total-impuesto]').textContent = 'L ' + lempiras.format(impuesto);
        totalCelda.textContent = 'L ' + lempiras.format(suma + impuesto);
    }

    function prepararFila(fila) {
        fila.querySelector('[data-quitar-linea]')?.classList.remove('hidden');
    }

    cuerpo.querySelectorAll('[data-linea]').forEach(prepararFila);

    cuerpo.addEventListener('change', event => {
        if (event.target.matches('[data-producto]')) {
            const opcion = event.target.selectedOptions[0];
            const precio = event.target.closest('[data-linea]').querySelector('input[data-precio]');
            if (precio && opcion?.dataset.precio && precio.value === '') precio.value = opcion.dataset.precio;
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

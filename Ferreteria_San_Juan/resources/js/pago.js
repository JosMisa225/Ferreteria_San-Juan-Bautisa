// Cobro de una venta: muestra «Paga con» y el cambio si el método es
// efectivo, o «Referencia» si es tarjeta o transferencia. El servidor vuelve
// a validar todo; esto solo ayuda al cajero.
const lempiras = new Intl.NumberFormat('es-HN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

export function iniciarPago(bloque) {
    const metodo = bloque.querySelector('[data-pago-metodo]');
    const efectivo = bloque.querySelector('[data-pago-efectivo]');
    const referencia = bloque.querySelector('[data-pago-referencia]');
    const monto = efectivo.querySelector('input');
    const cambio = bloque.querySelector('[data-pago-cambio]');
    const form = bloque.closest('form');

    // Total fijo (editar, convertir cotización) o el que calcula el formulario de venta.
    function total() {
        if (bloque.dataset.pagoTotal) return parseFloat(bloque.dataset.pagoTotal);
        const celda = form.querySelector('[data-total]');
        return celda?.dataset.valor ? parseFloat(celda.dataset.valor) : 0;
    }

    function actualizar() {
        const esEfectivo = metodo.selectedOptions[0]?.dataset.efectivo === '1';
        efectivo.hidden = !esEfectivo;
        referencia.hidden = esEfectivo;
        // Un campo oculto no se envía: así el servidor no recibe datos del otro método.
        monto.disabled = !esEfectivo;
        referencia.querySelector('input').disabled = esEfectivo;

        const recibido = parseFloat(monto.value);
        const aPagar = total();
        cambio.className = 'mt-1 text-sm font-medium';
        if (!esEfectivo || Number.isNaN(recibido) || aPagar <= 0) {
            cambio.textContent = '';
        } else if (recibido < aPagar) {
            cambio.textContent = `Faltan L ${lempiras.format(aPagar - recibido)}`;
            cambio.classList.add('text-red-700');
        } else {
            cambio.textContent = `Cambio: L ${lempiras.format(recibido - aPagar)}`;
            cambio.classList.add('text-green-700');
        }
    }

    metodo.addEventListener('change', actualizar);
    monto.addEventListener('input', actualizar);
    form.addEventListener('total-cambiado', actualizar);
    actualizar();
}

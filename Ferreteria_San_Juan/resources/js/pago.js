// Cobro de una venta: muestra «Paga con» y el cambio si el método es
// efectivo, o «Referencia» si es tarjeta o transferencia. El servidor vuelve
// a validar todo; esto solo ayuda al cajero.
//
// El error junto a «Paga con» sigue la misma regla que VentaService::cobro():
// el efectivo debe cubrir el total. Si el servidor rechazó el monto, su mensaje
// se quita en cuanto el monto alcanza (antes quedaba visible junto al cambio).
const lempiras = new Intl.NumberFormat('es-HN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

export function iniciarPago(bloque) {
    const metodo = bloque.querySelector('[data-pago-metodo]');
    const efectivo = bloque.querySelector('[data-pago-efectivo]');
    const referencia = bloque.querySelector('[data-pago-referencia]');
    const monto = efectivo.querySelector('input');
    const cambio = bloque.querySelector('[data-pago-cambio]');
    const form = bloque.closest('form');
    const campoReferencia = referencia.querySelector('input');

    // Un solo mensaje por campo: el del servidor (Blade) o el de aquí, en el mismo <p id="…-error">.
    function mostrarError(campo, texto) {
        let error = document.getElementById(`${campo.id}-error`);
        if (!error && texto) {
            error = document.createElement('p');
            error.id = `${campo.id}-error`;
            error.className = 'campo-error';
            campo.closest('[data-pago-efectivo], [data-pago-referencia]').append(error);
            const descritos = (campo.getAttribute('aria-describedby') ?? '').split(' ').filter(Boolean);
            if (!descritos.includes(error.id)) campo.setAttribute('aria-describedby', [...descritos, error.id].join(' '));
        }
        if (error) {
            error.textContent = texto;
            error.hidden = texto === '';
        }
        if (texto) campo.setAttribute('aria-invalid', 'true');
        else campo.removeAttribute('aria-invalid');
    }

    function errorEfectivo() {
        const recibido = parseFloat(monto.value);
        const aPagar = total();
        if (aPagar <= 0) return ''; // sin productos todavía: eso lo avisa el servidor
        if (monto.value.trim() === '' || Number.isNaN(recibido)) return 'Escriba con cuánto paga el cliente.';
        if (aPagar > 0 && Math.round(recibido * 100) < Math.round(aPagar * 100)) {
            return `El monto recibido no alcanza para el total de L ${lempiras.format(aPagar)}.`;
        }
        return '';
    }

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

    // «Monto exacto»: el cliente paga justo el total (sin cambio).
    const exacto = bloque.querySelector('[data-pago-exacto]');
    exacto?.classList.remove('hidden');
    exacto?.addEventListener('click', () => {
        const aPagar = total();
        if (aPagar <= 0) return;
        monto.value = aPagar.toFixed(2);
        monto.dispatchEvent(new Event('input', { bubbles: true }));
        monto.focus();
    });

    metodo.addEventListener('change', actualizar);
    monto.addEventListener('input', () => {
        actualizar();
        // Mientras corrige: el error se va en cuanto el monto es válido (no se muestra uno nuevo al escribir).
        if (monto.hasAttribute('aria-invalid') && errorEfectivo() === '') mostrarError(monto, '');
    });
    campoReferencia.addEventListener('input', () => {
        if (campoReferencia.value.trim() !== '') mostrarError(campoReferencia, '');
    });
    form.addEventListener('total-cambiado', () => {
        actualizar();
        if (monto.hasAttribute('aria-invalid') && errorEfectivo() === '') mostrarError(monto, '');
    });

    // Antes de enviar: mismo criterio que el servidor, para no perder un viaje (el carrito se conserva igual).
    form.addEventListener('submit', evento => {
        if (monto.disabled) return;
        const texto = errorEfectivo();
        if (texto === '') return;
        evento.preventDefault();
        mostrarError(monto, texto);
        monto.focus();
    });
    actualizar();
}

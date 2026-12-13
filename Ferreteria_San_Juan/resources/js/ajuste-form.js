// Formulario de ajuste de inventario: muestra la existencia del sistema del
// producto elegido (datos del buscador) y la diferencia con lo contado.
// El servidor vuelve a calcularla al guardar.
export function iniciarAjuste(form) {
    const producto = form.querySelector('[name="producto_id"]');
    const real = form.querySelector('[name="existencia_real"]');
    const sistema = form.querySelector('[data-ajuste-sistema]');
    const diferencia = form.querySelector('[data-ajuste-diferencia]');
    const motivo = form.querySelector('[data-ajuste-motivo]');
    const requerido = form.querySelector('[data-ajuste-requerido]');

    function actualizar() {
        const hay = parseFloat(producto.dataset.existencia);
        const unidad = producto.dataset.unidad ?? '';
        sistema.textContent = producto.value && Number.isFinite(hay) ? `${hay} ${unidad}`.trim() : '—';

        const contado = parseFloat(real.value);
        diferencia.classList.remove('text-emerald-700', 'text-red-700');
        if (!producto.value || !Number.isFinite(hay) || !Number.isFinite(contado)) {
            diferencia.textContent = '—';
            return;
        }
        const resta = Math.round((contado - hay) * 100) / 100;
        if (resta === 0) {
            diferencia.textContent = 'Coincide: no hace falta ajustar';
        } else if (resta > 0) {
            diferencia.textContent = `Sobran ${resta} (se suman)`;
            diferencia.classList.add('text-emerald-700');
        } else {
            diferencia.textContent = `Faltan ${-resta} (se restan)`;
            diferencia.classList.add('text-red-700');
        }
    }

    producto.addEventListener('change', actualizar);
    real.addEventListener('input', actualizar);
    motivo.addEventListener('change', () => requerido.classList.toggle('hidden', motivo.value !== 'Otro'));
    actualizar();
}

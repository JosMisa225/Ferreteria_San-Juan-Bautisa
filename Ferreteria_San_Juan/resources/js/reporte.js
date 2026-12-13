// Reportes (reportes/index.blade.php): el reporte se pide de nuevo al cambiar
// una fecha, y el botón muestra que está cargando. Sin JavaScript, el botón
// «Ver reporte» envía el formulario igual.
export function iniciarReporte(form) {
    const boton = form.querySelector('[data-ver-reporte]');

    const cargando = () => {
        boton.disabled = true;
        boton.setAttribute('aria-busy', 'true');
        boton.querySelector('[data-cargando]').classList.remove('hidden');
        boton.querySelector('[data-texto]').textContent = 'Generando…';
    };

    form.addEventListener('submit', cargando);

    for (const campo of form.querySelectorAll('input[type="date"]')) {
        // «change» llega al elegir en el calendario o al terminar de escribir la fecha.
        campo.addEventListener('change', () => {
            if (campo.value && form.checkValidity()) form.requestSubmit();
        });
    }

    // Al volver con «Atrás», el botón no debe quedar bloqueado.
    window.addEventListener('pageshow', () => {
        boton.disabled = false;
        boton.removeAttribute('aria-busy');
        boton.querySelector('[data-cargando]').classList.add('hidden');
        boton.querySelector('[data-texto]').textContent = 'Ver reporte';
    });
}

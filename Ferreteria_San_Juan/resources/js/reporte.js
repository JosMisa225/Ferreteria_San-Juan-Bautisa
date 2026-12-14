// Reportes (reportes/index.blade.php): el reporte se genera solo con «Ver reporte»
// (o un rango rápido); cambiar una fecha no recarga la página a medio escribir.
// Al volver, la página baja a los resultados (#resultados) y les pasa el foco.
// Sin JavaScript, el botón envía el formulario igual.
export function iniciarReporte(form) {
    const boton = form.querySelector('[data-ver-reporte]');

    form.addEventListener('submit', () => {
        boton.disabled = true;
        boton.setAttribute('aria-busy', 'true');
        boton.querySelector('[data-cargando]').classList.remove('hidden');
        boton.querySelector('[data-texto]').textContent = 'Generando…';
    });

    // Al volver con «Atrás», el botón no debe quedar bloqueado.
    window.addEventListener('pageshow', () => {
        boton.disabled = false;
        boton.removeAttribute('aria-busy');
        boton.querySelector('[data-cargando]').classList.add('hidden');
        boton.querySelector('[data-texto]').textContent = 'Ver reporte';
    });

    const resultados = document.querySelector('[data-resultados]');
    if (resultados && location.hash === '#resultados') resultados.focus({ preventScroll: false });
}

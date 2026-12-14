// Reportes (reportes/index.blade.php): no hay botón «Ver reporte». Al elegir una
// fecha completa y válida, el reporte se genera solo, tras una breve pausa (así no
// recarga mientras se escribe la fecha con el teclado). Los rangos rápidos son enlaces.
// Al volver, la página baja a los resultados (#resultados) y les pasa el foco.
// Sin JavaScript, el formulario muestra un botón (noscript).
export function iniciarReporte(form) {
    const aviso = form.querySelector('[data-actualizando]');
    const fechas = [...form.querySelectorAll('input[type="date"]')];
    let pausa = null;

    function generar() {
        const listas = fechas.every((campo) => campo.value !== '' && campo.validity.valid);
        const actual = new URLSearchParams(location.search);
        const cambio = fechas.some((campo) => (actual.get(campo.name) ?? '') !== campo.value);
        if (!listas || !cambio) return;
        aviso?.classList.replace('hidden', 'flex');
        form.requestSubmit();
    }

    fechas.forEach((campo) => campo.addEventListener('change', () => {
        clearTimeout(pausa);
        pausa = setTimeout(generar, 700);
    }));

    // Al volver con «Atrás», no debe quedar el aviso de «Actualizando».
    window.addEventListener('pageshow', () => aviso?.classList.replace('flex', 'hidden'));

    const resultados = document.querySelector('[data-resultados]');
    if (resultados && location.hash === '#resultados') resultados.focus({ preventScroll: false });
}

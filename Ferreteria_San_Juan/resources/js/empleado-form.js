// Formulario de empleados: la cuenta de acceso solo aparece (y es obligatoria)
// para los cargos con rol (Administrador, Cajero, Bodeguero); junto al cargo se
// muestra el rol que da o el aviso de que no tiene cuenta. Sin JavaScript el
// servidor aplica la misma regla.
export function iniciarEmpleado(form) {
    const cargo = form.querySelector('#cargo_id');
    const cuenta = form.querySelector('[data-cuenta]');
    const aviso = form.querySelector('[data-sin-cuenta]');
    const conRol = form.querySelector('[data-con-rol]');
    const rolTexto = form.querySelector('[data-rol-texto]');
    if (!cargo || !cuenta) return;
    const tieneCuenta = form.dataset.tieneCuenta === '1';

    function actualizar() {
        const opcion = cargo.selectedOptions[0];
        const rol = opcion?.dataset.rol ?? '';
        const elegido = Boolean(opcion?.value);
        const sinAcceso = elegido && rol === '';
        // Una cuenta que ya existe se sigue mostrando: el servidor avisa que debe darse de baja.
        const oculta = tieneCuenta ? false : !elegido || sinAcceso;
        cuenta.hidden = oculta;
        cuenta.disabled = oculta; // sus campos no se envían ni se validan en el navegador
        if (aviso) aviso.hidden = !sinAcceso;
        if (conRol) conRol.hidden = sinAcceso;
        if (rolTexto) rolTexto.textContent = elegido ? (rol || '—') : 'Según el cargo';
    }

    cargo.addEventListener('change', actualizar);
    actualizar();
}

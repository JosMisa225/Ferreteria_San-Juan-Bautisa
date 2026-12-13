// Formulario de empleados: la cuenta de acceso solo aparece para los cargos
// que tienen rol (Administrador, Cajero, Bodeguero, Conductor, Repartidor), y
// el rol se muestra según el cargo. Sin JavaScript, el servidor lo valida igual.
export function iniciarEmpleado(form) {
    const cargo = form.querySelector('#cargo_id');
    const cuenta = form.querySelector('[data-cuenta]');
    const aviso = form.querySelector('[data-sin-cuenta]');
    const rolTexto = form.querySelector('[data-rol-texto]');
    if (!cargo || !cuenta) return;
    const tieneCuenta = form.dataset.tieneCuenta === '1';

    function actualizar() {
        const opcion = cargo.selectedOptions[0];
        const rol = opcion?.dataset.rol ?? '';
        const elegido = Boolean(opcion?.value);
        const sinAcceso = elegido && rol === '';
        // Una cuenta que ya existe se sigue mostrando: el servidor avisa que debe darse de baja.
        cuenta.hidden = sinAcceso && !tieneCuenta;
        if (aviso) aviso.hidden = !sinAcceso;
        if (rolTexto) rolTexto.textContent = elegido ? (rol || '—') : 'Según el cargo';
        if (cuenta.hidden) {
            const check = cuenta.querySelector('input[type=checkbox][name=crear_cuenta]');
            if (check) check.checked = false;
        }
    }

    cargo.addEventListener('change', actualizar);
    actualizar();
}

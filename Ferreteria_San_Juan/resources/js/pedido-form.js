// Mejora progresiva del formulario de pedidos: muestra solo las direcciones del
// cliente elegido y oculta dirección y envío cuando se retira en tienda.
// Sin JavaScript se ven todas, agrupadas por cliente, y el servidor valida.
export function iniciarPedido(form) {
    const cliente = form.querySelector('[name=cliente_id]');
    const tipo = form.querySelector('[name=tipo_entrega_id]');
    const direccion = form.querySelector('[name=direccion_cliente_id]');
    const aviso = form.querySelector('[data-sin-direcciones]');
    const grupos = [...direccion.querySelectorAll('optgroup')];

    function actualizar() {
        let delCliente = null;
        for (const grupo of grupos) {
            const visible = grupo.dataset.cliente === cliente.value;
            grupo.hidden = !visible;
            grupo.disabled = !visible;
            if (visible) delCliente = grupo;
        }
        // Si la dirección elegida es de otro cliente, se limpia; si el cliente tiene una sola, se propone.
        const elegida = direccion.selectedOptions[0];
        if (elegida?.value && elegida.parentElement !== delCliente) direccion.value = '';
        if (!direccion.value && delCliente?.children.length === 1) direccion.value = delCliente.children[0].value;

        const aDomicilio = tipo.value === form.dataset.domicilio;
        form.querySelectorAll('[data-solo-domicilio]').forEach(bloque => bloque.classList.toggle('hidden', !aDomicilio));
        aviso.classList.toggle('hidden', !aDomicilio || !cliente.value || delCliente !== null);
    }

    cliente.addEventListener('change', actualizar);
    tipo.addEventListener('change', actualizar);
    actualizar();
}

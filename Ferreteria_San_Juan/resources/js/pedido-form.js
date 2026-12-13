// Formulario de pedidos: al elegir el cliente carga sus direcciones, oculta
// dirección y envío cuando se retira en tienda y muestra «Paga con» solo en
// efectivo. El servidor valida todo.
export function iniciarPedido(form) {
    const cliente = form.querySelector('[name=cliente_id]');
    const tipo = form.querySelector('[name=tipo_entrega_id]');
    const direccion = form.querySelector('[name=direccion_cliente_id]');
    const aviso = form.querySelector('[data-sin-direcciones]');
    const nueva = form.querySelector('[data-nueva-direccion]');
    let turno = 0;

    function mostrarDomicilio() {
        const aDomicilio = tipo.value === form.dataset.domicilio;
        form.querySelectorAll('[data-solo-domicilio]').forEach(bloque => bloque.classList.toggle('hidden', !aDomicilio));
    }

    /** Llena la lista de direcciones; con una sola, la propone. */
    function llenar(direcciones, elegida = '') {
        const primera = new Option(cliente.value ? '— Seleccione —' : 'Primero elija el cliente', '');
        direccion.replaceChildren(primera, ...direcciones.map(d => new Option(d.texto, d.id)));
        direccion.value = elegida || (direcciones.length === 1 ? String(direcciones[0].id) : '');
        aviso.classList.toggle('hidden', !cliente.value || direcciones.length > 0);
        if (nueva) nueva.disabled = !cliente.value;
    }

    async function cargarDirecciones() {
        const actual = ++turno;
        if (!cliente.value) return llenar([]);
        direccion.replaceChildren(new Option('Cargando direcciones…', ''));
        const url = new URL(direccion.dataset.url, window.location.href);
        url.searchParams.set('cliente_id', cliente.value);
        try {
            const respuesta = await fetch(url, { credentials: 'same-origin', headers: { Accept: 'application/json' } });
            if (!respuesta.ok) throw new Error();
            const { data } = await respuesta.json();
            if (actual === turno) llenar(data);
        } catch {
            if (actual === turno) direccion.replaceChildren(new Option('No se pudieron cargar las direcciones. Recargue la página.', ''));
        }
    }

    // La dirección creada en el diálogo se agrega y queda elegida.
    form.addEventListener('direccion-creada', event => {
        const opciones = [...direccion.options].slice(1).map(o => ({ id: o.value, texto: o.text }));
        llenar([...opciones, event.detail], String(event.detail.id));
    });

    if (cliente.type === 'hidden' && cliente.closest('[data-buscador]')) cliente.addEventListener('change', cargarDirecciones);
    tipo.addEventListener('change', mostrarDomicilio);
    mostrarDomicilio();

    const metodo = form.querySelector('select[name=metodo_pago_id]');
    const pagaCon = form.querySelector('[data-solo-efectivo]');
    if (metodo && pagaCon) {
        const mostrarPagaCon = () => {
            const efectivo = metodo.selectedOptions[0]?.dataset.efectivo === '1';
            pagaCon.classList.toggle('hidden', !efectivo);
            pagaCon.querySelector('input').disabled = !efectivo;
        };
        metodo.addEventListener('change', mostrarPagaCon);
        mostrarPagaCon();
    }
}

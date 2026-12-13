// Formulario de rutas: al cambiar la fecha pide al servidor qué vehículos y
// empleados están libres ese día y vuelve a dibujar las listas, conservando lo
// elegido. También limita los repartidores al máximo. El servidor valida todo.
export function iniciarRuta(form) {
    const campos = form.querySelector('[data-ruta-campos]');
    const fecha = form.querySelector('#fecha');
    const estado = form.querySelector('[data-ruta-estado]');
    const vehiculo = form.querySelector('[data-lista="vehiculos"]');
    const conductor = form.querySelector('[data-lista="conductores"]');
    const repartidores = form.querySelector('[data-lista="repartidores"]');
    const maximo = Number(repartidores.dataset.maximo);
    let turno = 0;

    const etiqueta = item => item.texto + (item.ocupado ? ` — ocupado en ${item.ocupado}` : '');

    /** Vuelve a llenar un select; lo elegido que quedó ocupado se quita y se avisa. */
    function llenarSelect(select, items, conDetalle = false) {
        const elegido = select.value;
        const opciones = items.map(item => {
            const texto = conDetalle && item.detalle ? `${item.texto} (${item.detalle})` : item.texto;
            const opcion = new Option(etiqueta({ ...item, texto }), item.id);
            opcion.disabled = Boolean(item.ocupado);
            return opcion;
        });
        select.replaceChildren(new Option(select.dataset.vacio ?? '— Seleccione —', ''), ...opciones);
        const sigue = items.find(item => String(item.id) === elegido);
        select.value = sigue && !sigue.ocupado ? elegido : '';
        return sigue?.ocupado ? sigue.texto : null;
    }

    function llenarRepartidores(items) {
        const marcados = new Set([...repartidores.querySelectorAll('input:checked')].map(c => c.value));
        const perdidos = [];
        repartidores.replaceChildren(...items.map(item => {
            const fila = document.createElement('label');
            fila.className = 'flex min-h-11 items-center gap-3 rounded px-2 hover:bg-slate-50' + (item.ocupado ? ' text-tinta-suave' : '');
            const casilla = document.createElement('input');
            Object.assign(casilla, { type: 'checkbox', name: 'repartidores[]', value: item.id, className: 'size-5' });
            casilla.disabled = Boolean(item.ocupado);
            if (item.ocupado) casilla.dataset.ocupado = item.ocupado;
            casilla.checked = marcados.has(String(item.id)) && !item.ocupado;
            if (marcados.has(String(item.id)) && item.ocupado) perdidos.push(item.texto);
            const texto = document.createElement('span');
            texto.textContent = etiqueta(item) + (item.detalle ? ` · ${item.detalle}` : '');
            fila.append(casilla, texto);
            return fila;
        }));
        limitarRepartidores();
        return perdidos;
    }

    function limitarRepartidores() {
        const casillas = [...repartidores.querySelectorAll('input[type=checkbox]')];
        const lleno = casillas.filter(c => c.checked).length >= maximo;
        casillas.forEach(c => {
            if (!c.checked) c.disabled = lleno || 'ocupado' in c.dataset;
        });
    }

    async function actualizar() {
        if (!/^\d{4}-\d{2}-\d{2}$/.test(fecha.value)) return;
        const actual = ++turno;
        estado.textContent = 'Revisando quién está libre ese día…';
        const url = new URL(campos.dataset.url, window.location.href);
        url.searchParams.set('fecha', fecha.value);
        if (campos.dataset.ruta) url.searchParams.set('ruta_id', campos.dataset.ruta);
        try {
            const respuesta = await fetch(url, { credentials: 'same-origin', headers: { Accept: 'application/json' } });
            if (!respuesta.ok) throw new Error();
            const { data } = await respuesta.json();
            if (actual !== turno) return;
            const perdidos = [
                llenarSelect(vehiculo, data.vehiculos, true) && 'el vehículo',
                llenarSelect(conductor, data.conductores),
                ...llenarRepartidores(data.repartidores),
            ].filter(Boolean);
            const dia = fecha.value.split('-').reverse().join('/');
            estado.textContent = perdidos.length
                ? `Ya van en otra ruta el ${dia}: ${perdidos.join(', ')}. Elija otros.`
                : `Se muestra lo libre para el ${dia}.`;
        } catch {
            if (actual === turno) estado.textContent = 'No se pudo revisar la disponibilidad. Al guardar, el servidor la comprobará.';
        }
    }

    fecha.addEventListener('change', actualizar);
    repartidores.addEventListener('change', limitarRepartidores);
    limitarRepartidores();
}

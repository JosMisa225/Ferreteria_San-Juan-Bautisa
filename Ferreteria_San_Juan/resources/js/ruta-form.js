// Formulario de rutas: al cambiar la fecha pide al servidor qué vehículos y empleados están libres ese día
// y vuelve a dibujar las listas solo con los libres. Lo elegido NUNCA se borra: si quedó ocupado se marca y se avisa (el
// servidor lo rechaza al guardar, y así nadie pierde el vehículo o el personal ya asignado sin pedirlo).
import { reemplazarOpciones } from './seleccion-lista';

export function iniciarRuta(form) {
    const campos = form.querySelector('[data-ruta-campos]');
    const fecha = form.querySelector('#fecha');
    const estado = form.querySelector('[data-ruta-estado]');
    const vehiculo = form.querySelector('[data-lista="vehiculos"]');
    const conductor = form.querySelector('[data-lista="conductores"]');
    const repartidores = form.querySelector('[data-lista="repartidores"]');
    let turno = 0;

    const etiqueta = item => item.texto + (item.ocupado ? ` — ocupado en ${item.ocupado}` : '');

    /** Vuelve a llenar un select conservando lo elegido; devuelve su nombre si quedó ocupado. */
    function llenarSelect(select, items, conDetalle = false) {
        const elegido = select.value;
        const visibles = items.filter(item => !item.ocupado || String(item.id) === elegido);
        const opciones = visibles.map(item => {
            const texto = conDetalle && item.detalle ? `${item.texto} (${item.detalle})` : item.texto;
            return new Option(etiqueta({ ...item, texto }), item.id);
        });
        const vacio = visibles.length ? '— Seleccione —' : '— Ninguno libre ese día —';
        select.replaceChildren(new Option(vacio, ''), ...opciones);
        select.value = elegido;
        const sigue = items.find(item => String(item.id) === elegido);
        return sigue?.ocupado ? sigue.texto : null;
    }

    async function actualizar() {
        if (!/^\d{4}-\d{2}-\d{2}$/.test(fecha.value)) return;
        const actual = ++turno;
        const url = new URL(campos.dataset.url, window.location.href);
        url.searchParams.set('fecha', fecha.value);
        if (campos.dataset.ruta) url.searchParams.set('ruta_id', campos.dataset.ruta);
        try {
            const respuesta = await fetch(url, { credentials: 'same-origin', headers: { Accept: 'application/json' } });
            if (!respuesta.ok) throw new Error();
            const { data } = await respuesta.json();
            if (actual !== turno) return;
            const chocan = [
                llenarSelect(vehiculo, data.vehiculos, true) && 'el vehículo',
                llenarSelect(conductor, data.conductores),
                ...reemplazarOpciones(repartidores, data.repartidores),
            ].filter(Boolean);
            estado.textContent = chocan.length ? `Ese día ya van en otra ruta: ${chocan.join(', ')}.` : '';
        } catch {
            if (actual === turno) estado.textContent = '';
        }
    }

    fecha.addEventListener('change', actualizar);
}

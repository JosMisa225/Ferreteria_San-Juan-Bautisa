// Catálogo del espacio comercial (venta, cotización y pedido): productos que se
// cargan del servidor (GET /buscar/catalogo) con búsqueda al escribir, filtro por
// categoría, «Ver más» y vista en cuadrícula o lista. Al tocar un producto se
// agrega al formulario (evento «agregar-producto», que atiende cotizacion-lineas.js).
// Enter en la búsqueda agrega el producto cuyo código coincide: así funciona un
// lector de código de barras, que escribe el código y pulsa Enter.
const lempiras = new Intl.NumberFormat('es-HN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
const DESTINOS = { venta: 'a la venta', cotizacion: 'a la cotización', pedido: 'al pedido' };
const CAJA = '<svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m21 7.5-9-5.25L3 7.5m18 0-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9"/></svg>';
const CLAVE_VISTA = 'pos-vista';

export function iniciarPos(panel) {
    const form = panel.closest('form') ?? document.querySelector('[data-form-venta], [data-form-cotizacion]');
    if (!form) return;
    const destino = DESTINOS[panel.dataset.destino] ?? DESTINOS.venta;
    const buscar = panel.querySelector('[data-pos-buscar]');
    const categoria = panel.querySelector('[data-pos-categoria]');
    const lista = panel.querySelector('[data-pos-lista]');
    const estado = panel.querySelector('[data-pos-estado]');
    const mas = panel.querySelector('[data-pos-mas]');
    const botonesVista = [...panel.querySelectorAll('[data-pos-vista]')];
    let vista = localStorage.getItem(CLAVE_VISTA) === 'lista' ? 'lista' : 'cuadricula';
    let siguiente = 1;
    let turno = 0;
    let espera;
    let productos = [];
    panel.classList.remove('hidden');

    function aplicarVista() {
        lista.className = vista === 'lista'
            ? 'divide-y divide-linea rounded-lg border border-linea'
            : 'grid grid-cols-2 gap-2 sm:grid-cols-3 2xl:grid-cols-4';
        botonesVista.forEach(b => b.setAttribute('aria-pressed', String(b.dataset.posVista === vista)));
        lista.replaceChildren(...productos.map(tarjeta));
    }

    function agregar(item) {
        form.dispatchEvent(new CustomEvent('agregar-producto', { detail: item }));
        estado.textContent = `Se agregó ${item.nombre}.`;
    }

    function tarjeta(item) {
        const existencia = parseFloat(item.datos.existencia);
        const agotado = !(existencia > 0);
        const li = document.createElement('li');
        const boton = document.createElement('button');
        boton.type = 'button';
        boton.disabled = agotado;
        boton.setAttribute('aria-label', `Agregar ${item.nombre}, L ${lempiras.format(item.datos.precio)}${agotado ? ', agotado' : ''}`);

        // Foto solo si existe; sin foto, un icono pequeño (no un recuadro gris grande).
        const foto = document.createElement('span');
        if (item.imagen) {
            const img = document.createElement('img');
            Object.assign(img, { src: item.imagen, alt: '', loading: 'lazy', decoding: 'async', className: 'size-full object-contain' });
            foto.append(img);
        } else {
            foto.innerHTML = CAJA;
        }

        const nombre = document.createElement('span');
        nombre.className = 'line-clamp-2 text-sm leading-snug font-medium';
        nombre.textContent = item.nombre;
        const codigo = document.createElement('span');
        codigo.className = 'font-mono text-xs text-tinta-suave';
        codigo.textContent = item.codigo;
        const precio = document.createElement('span');
        precio.className = 'font-mono text-sm font-semibold whitespace-nowrap';
        precio.textContent = 'L ' + lempiras.format(item.datos.precio);
        const hay = document.createElement('span');
        hay.className = 'text-xs whitespace-nowrap ' + (agotado ? 'font-medium text-red-700' : 'text-tinta-suave');
        hay.textContent = agotado ? 'Agotado' : `hay ${existencia} ${item.datos.unidad ?? ''}`.trim();

        const base = 'w-full cursor-pointer text-left transition-colors duration-150 hover:bg-marca-suave focus-visible:outline-2 focus-visible:outline-offset-2 disabled:cursor-not-allowed disabled:opacity-55 motion-reduce:transition-none';
        if (vista === 'lista') {
            boton.className = `${base} flex min-h-12 items-center gap-3 px-3 py-2`;
            foto.className = 'grid size-9 shrink-0 place-items-center overflow-hidden rounded-md bg-superficie-2 text-tinta-suave';
            const texto = document.createElement('span');
            texto.className = 'flex min-w-0 flex-1 flex-col';
            nombre.classList.replace('line-clamp-2', 'truncate');
            texto.append(nombre, codigo);
            const cifras = document.createElement('span');
            cifras.className = 'flex flex-col items-end';
            cifras.append(precio, hay);
            boton.append(foto, texto, cifras);
        } else {
            boton.className = `${base} flex h-full flex-col gap-1 rounded-lg border border-linea bg-superficie p-2 hover:border-marca/40`;
            foto.className = item.imagen
                ? 'mb-1 grid aspect-[4/3] place-items-center overflow-hidden rounded-md bg-white'
                : 'mb-1 grid size-8 place-items-center rounded-md bg-superficie-2 text-tinta-suave';
            const pie = document.createElement('span');
            pie.className = 'mt-auto flex flex-wrap items-baseline justify-between gap-x-2 pt-1';
            pie.append(precio, hay);
            boton.append(foto, nombre, codigo, pie);
        }
        boton.addEventListener('click', () => agregar(item));
        li.append(boton);
        return li;
    }

    async function cargar(reiniciar) {
        const actual = ++turno;
        if (reiniciar) siguiente = 1;
        const url = new URL(panel.dataset.url, window.location.href);
        url.searchParams.set('q', buscar.value.trim());
        if (categoria.value) url.searchParams.set('categoria_id', categoria.value);
        url.searchParams.set('page', String(siguiente));
        estado.textContent = 'Cargando productos…';
        mas.disabled = true;
        try {
            const respuesta = await fetch(url, { credentials: 'same-origin', headers: { Accept: 'application/json' } });
            if (!respuesta.ok) throw new Error();
            const { data, siguiente: proxima } = await respuesta.json();
            if (actual !== turno) return null;
            productos = reiniciar ? data : [...productos, ...data];
            if (reiniciar) lista.replaceChildren();
            lista.append(...data.map(tarjeta));
            siguiente = proxima;
            mas.classList.toggle('hidden', !proxima);
            estado.textContent = productos.length ? `Toque un producto para agregarlo ${destino}.` : 'No se encontraron productos.';
            return data;
        } catch {
            if (actual === turno) estado.textContent = 'No se pudieron cargar los productos. Puede usar el buscador de cada línea.';
            return null;
        } finally {
            mas.disabled = false;
        }
    }

    // Enter: nunca envía el formulario. Agrega el producto con ese código exacto
    // (o el único resultado) y limpia la búsqueda para el siguiente escaneo.
    buscar.addEventListener('keydown', async evento => {
        if (evento.key !== 'Enter') return;
        evento.preventDefault();
        clearTimeout(espera);
        const texto = buscar.value.trim().toLowerCase();
        if (!texto) return;
        const data = await cargar(true);
        if (!data) return;
        const exacto = data.find(p => String(p.codigo).toLowerCase() === texto) ?? (data.length === 1 ? data[0] : null);
        if (!exacto) {
            estado.textContent = data.length ? 'Hay varios productos: toque el que necesita.' : `No hay un producto con «${buscar.value.trim()}».`;
            return;
        }
        if (!(parseFloat(exacto.datos.existencia) > 0)) {
            estado.textContent = `${exacto.nombre} está agotado.`;
            return;
        }
        agregar(exacto);
        buscar.value = '';
        cargar(true).then(() => { estado.textContent = `Se agregó ${exacto.nombre}.`; });
    });

    botonesVista.forEach(boton => boton.addEventListener('click', () => {
        vista = boton.dataset.posVista;
        localStorage.setItem(CLAVE_VISTA, vista);
        aplicarVista();
    }));
    buscar.addEventListener('input', () => { clearTimeout(espera); espera = setTimeout(() => cargar(true), 300); });
    categoria.addEventListener('change', () => cargar(true));
    mas.addEventListener('click', () => cargar(false));
    aplicarVista();
    cargar(true);
}

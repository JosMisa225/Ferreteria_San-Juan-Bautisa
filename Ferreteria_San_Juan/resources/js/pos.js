// Catálogo del punto de venta: tarjetas con foto que se cargan del servidor
// (GET /buscar/catalogo), con búsqueda al escribir, filtro por categoría y
// «Ver más». Al tocar una tarjeta se agrega el producto a la venta o al
// pedido (evento «agregar-producto», que atiende cotizacion-lineas.js).
const lempiras = new Intl.NumberFormat('es-HN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

export function iniciarPos(panel) {
    const form = panel.closest('form') ?? document.querySelector('[data-form-venta]');
    if (!form) return;
    const destino = panel.dataset.destino === 'pedido' ? 'al pedido' : 'a la venta';
    const buscar = panel.querySelector('[data-pos-buscar]');
    const categoria = panel.querySelector('[data-pos-categoria]');
    const lista = panel.querySelector('[data-pos-lista]');
    const estado = panel.querySelector('[data-pos-estado]');
    const mas = panel.querySelector('[data-pos-mas]');
    let siguiente = 1;
    let turno = 0;
    let espera;
    panel.classList.remove('hidden');

    function tarjeta(item) {
        const existencia = parseFloat(item.datos.existencia);
        const agotado = !(existencia > 0);
        const li = document.createElement('li');
        const boton = document.createElement('button');
        boton.type = 'button';
        boton.disabled = agotado;
        boton.className = 'flex h-full w-full cursor-pointer flex-col overflow-hidden rounded-lg border border-slate-200 bg-white text-left transition-colors duration-200 hover:border-acero focus-visible:outline-2 focus-visible:outline-offset-2 disabled:cursor-not-allowed disabled:opacity-60 motion-reduce:transition-none';
        boton.setAttribute('aria-label', `Agregar ${item.nombre}, L ${lempiras.format(item.datos.precio)}${agotado ? ', agotado' : ''}`);

        const foto = document.createElement('div');
        foto.className = 'flex aspect-square items-center justify-center bg-slate-100 text-slate-400';
        if (item.imagen) {
            const img = document.createElement('img');
            Object.assign(img, { src: item.imagen, alt: '', loading: 'lazy', className: 'size-full object-cover' });
            foto.append(img);
        } else {
            foto.innerHTML = '<svg class="size-10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m21 7.5-9-5.25L3 7.5m18 0-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9"/></svg>';
        }

        const texto = document.createElement('div');
        texto.className = 'flex flex-1 flex-col gap-1 p-2';
        const nombre = document.createElement('span');
        nombre.className = 'line-clamp-2 text-sm font-medium';
        nombre.textContent = item.nombre;
        const codigo = document.createElement('span');
        codigo.className = 'font-mono text-xs text-tinta-suave';
        codigo.textContent = item.codigo;
        const pie = document.createElement('span');
        pie.className = 'mt-auto flex flex-wrap items-baseline justify-between gap-x-2';
        const precio = document.createElement('span');
        precio.className = 'font-mono font-semibold whitespace-nowrap';
        precio.textContent = 'L ' + lempiras.format(item.datos.precio);
        const hay = document.createElement('span');
        hay.className = 'text-xs ' + (agotado ? 'font-medium text-red-700' : 'text-tinta-suave');
        hay.textContent = agotado ? 'Agotado' : `hay ${existencia} ${item.datos.unidad ?? ''}`.trim();
        pie.append(precio, hay);
        texto.append(nombre, codigo, pie);

        boton.append(foto, texto);
        boton.addEventListener('click', () => {
            form.dispatchEvent(new CustomEvent('agregar-producto', { detail: item }));
            estado.textContent = `Se agregó ${item.nombre}.`;
        });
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
            if (actual !== turno) return;
            if (reiniciar) lista.replaceChildren();
            lista.append(...data.map(tarjeta));
            siguiente = proxima;
            mas.classList.toggle('hidden', !proxima);
            estado.textContent = lista.children.length ? `Toque un producto para agregarlo ${destino}.` : 'No se encontraron productos.';
        } catch {
            if (actual === turno) estado.textContent = 'No se pudieron cargar los productos. Puede usar el buscador de cada línea.';
        } finally {
            mas.disabled = false;
        }
    }

    buscar.addEventListener('input', () => { clearTimeout(espera); espera = setTimeout(() => cargar(true), 300); });
    categoria.addEventListener('change', () => cargar(true));
    mas.addEventListener('click', () => cargar(false));
    cargar(true);
}

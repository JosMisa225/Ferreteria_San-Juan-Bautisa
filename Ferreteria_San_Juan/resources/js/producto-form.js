// Producto nuevo: al elegir la categoría se pide el siguiente código libre
// (GET /productos/siguiente-codigo?categoria_id=) y se escribe en «Código».
// Si la persona ya escribió su propio código, no se toca.
export function iniciarProducto(caja) {
    const categoria = caja.querySelector('#categoria_id');
    const codigo = caja.querySelector('#codigo');
    const ayuda = caja.querySelector('[data-codigo-ayuda]');
    let sugerido = '';
    let pedido = 0;

    async function sugerir() {
        if (!categoria.value || (codigo.value.trim() && codigo.value.trim() !== sugerido)) return;
        const numero = ++pedido;
        try {
            const url = `${caja.dataset.urlCodigo}?categoria_id=${encodeURIComponent(categoria.value)}`;
            const respuesta = await fetch(url, { headers: { Accept: 'application/json' } });
            if (!respuesta.ok) throw new Error(respuesta.status);
            const { codigo: nuevo } = await respuesta.json();
            if (numero !== pedido) return; // llegó una respuesta más nueva
            sugerido = nuevo;
            codigo.value = nuevo;
            ayuda.textContent = `Código sugerido para la categoría: ${nuevo}. Puede cambiarlo.`;
        } catch {
            ayuda.textContent = 'No se pudo sugerir el código; escríbalo o déjelo vacío para asignarlo al guardar.';
        }
    }

    categoria.addEventListener('change', sugerir);
    sugerir(); // al volver con errores, si ya había categoría
}

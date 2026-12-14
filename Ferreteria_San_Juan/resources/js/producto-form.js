// Código del producto: no se escribe, sale de la categoría (HE-0005) y lo
// asigna el servidor al guardar. Aquí solo se muestra el que tendrá:
// al crear, el siguiente libre de la categoría elegida; al editar, el actual,
// o el siguiente de la nueva categoría si se cambia.
export function iniciarProducto(caja) {
    const categoria = caja.querySelector('#categoria_id');
    const valor = caja.querySelector('[data-codigo-valor]');
    const ayuda = caja.querySelector('[data-codigo-ayuda]');
    const original = caja.dataset.categoriaOriginal ?? '';
    const codigoOriginal = caja.dataset.codigoOriginal ?? '';
    const editando = original !== '';
    let pedido = 0;

    async function mostrar() {
        const numero = ++pedido;
        if (editando && categoria.value === original) {
            valor.textContent = codigoOriginal;
            ayuda.textContent = 'Fijo. Solo cambia si cambia la categoría.';
            return;
        }
        if (!categoria.value) {
            valor.textContent = '—';
            ayuda.textContent = 'Se asigna según la categoría al guardar.';
            return;
        }
        try {
            const url = `${caja.dataset.urlCodigo}?categoria_id=${encodeURIComponent(categoria.value)}`;
            const respuesta = await fetch(url, { headers: { Accept: 'application/json' } });
            if (!respuesta.ok) throw new Error(respuesta.status);
            const { codigo } = await respuesta.json();
            if (numero !== pedido) return; // llegó una respuesta más nueva
            valor.textContent = codigo;
            ayuda.textContent = editando
                ? `Al guardar pasará de ${codigoOriginal} a ${codigo} (código de la nueva categoría).`
                : 'Siguiente código libre de la categoría; se confirma al guardar.';
        } catch {
            valor.textContent = '—';
            ayuda.textContent = 'Se asigna según la categoría al guardar.';
        }
    }

    categoria.addEventListener('change', mostrar);
    mostrar(); // al volver con errores, si ya había categoría
}

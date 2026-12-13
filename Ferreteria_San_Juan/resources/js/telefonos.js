// Añadir y quitar casillas de teléfono. Sin JavaScript queda la primera casilla y las ya registradas.
export function iniciarTelefonos(grupo) {
    const lista = grupo.querySelector('[data-lista]');
    const anadir = grupo.querySelector('[data-anadir]');
    const maximo = Number(grupo.dataset.maximo);

    function refrescar() {
        const casillas = [...lista.children];
        casillas.forEach((casilla, i) => {
            casilla.querySelector('input').setAttribute('aria-label', `Teléfono ${i + 1}`);
            casilla.querySelector('[data-contacto]')?.setAttribute('aria-label', `Contacto del teléfono ${i + 1}`);
            const quitar = casilla.querySelector('[data-quitar]');
            quitar.setAttribute('aria-label', `Quitar teléfono ${i + 1}`);
            quitar.hidden = casillas.length === 1;
        });
        anadir.hidden = casillas.length >= maximo;
    }

    anadir.addEventListener('click', () => {
        const nueva = lista.firstElementChild.cloneNode(true);
        nueva.querySelectorAll('[data-error]').forEach(p => p.remove());
        nueva.querySelectorAll('input').forEach(entrada => {
            entrada.value = '';
            entrada.removeAttribute('aria-invalid');
            entrada.removeAttribute('aria-describedby');
        });
        const campo = nueva.querySelector('input');
        lista.append(nueva);
        refrescar();
        campo.focus();
    });
    lista.addEventListener('click', event => {
        const quitar = event.target.closest('[data-quitar]');
        if (!quitar || lista.children.length === 1) return;
        quitar.closest('[data-telefono]').remove();
        refrescar();
        lista.lastElementChild.querySelector('input').focus();
    });
    refrescar();
}

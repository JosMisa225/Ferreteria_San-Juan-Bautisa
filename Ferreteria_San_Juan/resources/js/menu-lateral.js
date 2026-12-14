// Menú lateral contraíble (escritorio) y menús desplegables (<details data-desplegable>).
// El estado del menú se guarda en localStorage; el <head> lo aplica antes de pintar.
export function iniciarMenuLateral() {
    const raiz = document.documentElement;
    const boton = document.querySelector('[data-contraer-menu]');
    const texto = boton?.querySelector('[data-contraer-texto]');

    function pintar() {
        const compacto = raiz.dataset.menu === 'compacto';
        const etiqueta = compacto ? 'Expandir menú' : 'Contraer menú';
        boton?.setAttribute('aria-expanded', String(!compacto));
        boton?.setAttribute('title', etiqueta);
        if (texto) texto.textContent = etiqueta;
    }

    boton?.addEventListener('click', () => {
        if (raiz.dataset.menu === 'compacto') delete raiz.dataset.menu;
        else raiz.dataset.menu = 'compacto';
        try {
            localStorage.setItem('menu', raiz.dataset.menu ?? 'amplio');
        } catch {
            // Sin almacenamiento (modo privado): solo dura esta página.
        }
        pintar();
    });
    pintar();

    // Partes de cada módulo en el menú: la flecha las muestra u oculta sin salir de la página.
    document.querySelectorAll('[data-menu-partes]').forEach(flecha => {
        const lista = document.getElementById(flecha.dataset.menuPartes);
        if (!lista) return;
        const modulo = flecha.dataset.modulo;
        flecha.hidden = false;
        flecha.addEventListener('click', () => {
            const abrir = lista.hidden;
            lista.hidden = !abrir;
            flecha.setAttribute('aria-expanded', String(abrir));
            flecha.setAttribute('aria-label', `${abrir ? 'Ocultar' : 'Mostrar'} las partes de ${modulo}`);
        });
    });

    // Desplegables: uno abierto a la vez; se cierran al hacer clic fuera o con Escape.
    const desplegables = [...document.querySelectorAll('details[data-desplegable]')];
    desplegables.forEach(d => d.addEventListener('toggle', () => {
        if (d.open) desplegables.filter(o => o !== d).forEach(o => (o.open = false));
    }));
    document.addEventListener('click', e => {
        desplegables.forEach(d => { if (d.open && !d.contains(e.target)) d.open = false; });
    });
    document.addEventListener('keydown', e => {
        if (e.key !== 'Escape') return;
        desplegables.forEach(d => {
            if (!d.open) return;
            d.open = false;
            d.querySelector('summary')?.focus();
        });
    });
}

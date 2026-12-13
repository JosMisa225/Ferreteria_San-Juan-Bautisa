// Mejora progresiva para listados Blade SSR (base: skill isc305).
// Sin JavaScript, el formulario GET y los enlaces de paginación siguen funcionando.
export function iniciarListado(form) {
    const region = document.getElementById(form.dataset.region);
    const status = form.parentElement.querySelector('[data-list-status]');
    if (!region || !status) return;
    let timer;
    let controller;
    let sequence = 0;

    function invalidar() {
        clearTimeout(timer);
        sequence += 1;
        controller?.abort();
    }

    function urlFormulario() {
        const url = new URL(form.action, window.location.href);
        url.search = '';
        for (const [key, value] of new FormData(form)) {
            if (typeof value === 'string' && value !== '' && key !== 'page') {
                url.searchParams.append(key, value);
            }
        }
        return url;
    }

    async function cargar(url, cambiarUrl = true) {
        invalidar();
        if (url.origin !== window.location.origin) return;
        const actual = sequence;
        controller = new AbortController();
        region.setAttribute('aria-busy', 'true');
        status.textContent = 'Cargando resultados…';
        try {
            const response = await fetch(url, {
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'text/html' },
                signal: controller.signal,
            });
            if (actual !== sequence) return;
            if (response.redirected || response.status === 401 || response.status === 419) {
                status.textContent = 'La sesión expiró. Recargue para iniciar sesión.';
                return;
            }
            if (!response.ok || !response.headers.get('content-type')?.includes('text/html')) {
                throw new Error('No se pudo actualizar la tabla. Revise los filtros.');
            }
            const html = await response.text();
            if (actual !== sequence) return;
            region.innerHTML = html; // Parcial Blade de confianza del mismo origen.
            if (cambiarUrl) window.history.replaceState(null, '', url);
            status.textContent = 'Resultados actualizados.';
        } catch (error) {
            if (actual === sequence && error.name !== 'AbortError') {
                status.textContent = error.message || 'Error al consultar los registros.';
            }
        } finally {
            if (actual === sequence) region.removeAttribute('aria-busy');
        }
    }

    function limpiarBuscadores(solo = null) {
        (solo ? [solo] : form.querySelectorAll('[data-buscador]')).forEach(caja => {
            caja.querySelector('[data-buscador-texto]').value = '';
            const detalle = caja.querySelector('[data-buscador-detalle]');
            if (detalle) detalle.textContent = '';
        });
    }

    form.addEventListener('submit', event => {
        event.preventDefault();
        cargar(urlFormulario());
    });
    form.querySelector('[name="q"]')?.addEventListener('input', () => {
        invalidar();
        region.removeAttribute('aria-busy');
        status.textContent = 'Esperando búsqueda…';
        timer = setTimeout(() => cargar(urlFormulario()), 300);
    });
    // Los buscadores (<x-buscador>) avisan con «change» en su campo oculto; su texto no filtra.
    form.addEventListener('change', event => {
        if (event.target.name && event.target.name !== 'q') cargar(urlFormulario());
    });
    // «Limpiar»: vacía búsqueda y filtros y vuelve a la página 1. Se queda en activos o eliminados («ver»).
    form.querySelector('[data-list-clear]')?.addEventListener('click', event => {
        event.preventDefault();
        for (const control of form.elements) {
            if (control.name && control.name !== 'ver' && ['INPUT', 'SELECT'].includes(control.tagName) && control.type !== 'submit') {
                control.value = '';
            }
        }
        limpiarBuscadores();
        cargar(urlFormulario());
    });
    form.addEventListener('reset', () => {
        invalidar();
        // Esperar al restablecimiento nativo de los controles.
        timer = setTimeout(() => cargar(urlFormulario()), 0);
    });
    region.addEventListener('click', event => {
        const link = event.target.closest('a[data-page-link], nav[role="navigation"] a');
        if (!link || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        const url = new URL(link.href, window.location.href);
        if (url.origin !== window.location.origin) return;
        event.preventDefault();
        cargar(url);
    });
    window.addEventListener('popstate', () => {
        const url = new URL(window.location.href);
        for (const control of form.elements) {
            if (!control.name || ['submit', 'reset', 'button'].includes(control.type)) continue;
            // Patrón para búsqueda y filtros de texto/select/date simples.
            control.value = url.searchParams.get(control.name) ?? '';
        }
        // El texto de un buscador solo se conserva si sigue elegido el mismo valor.
        form.querySelectorAll('[data-buscador]').forEach(caja => {
            if (!caja.querySelector('input[type=hidden]').value) limpiarBuscadores(caja);
        });
        cargar(url, false);
    });
}

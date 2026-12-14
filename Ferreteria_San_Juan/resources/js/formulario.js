// Validación visual en el navegador (form[data-validar]): marca en rojo un campo
// obligatorio vacío al salir de él y, al enviar, lleva al primero que falte.
// El servidor sigue validando todo; esto solo avisa antes.
export function iniciarFormulario(form) {
    const obligatorios = () => [...form.querySelectorAll('input[required], select[required], textarea[required]')]
        .filter(c => !c.disabled && c.type !== 'hidden' && c.offsetParent !== null);

    function mensaje(campo) {
        const id = `${campo.id}-error-cliente`;
        let p = document.getElementById(id);
        if (!p) {
            p = document.createElement('p');
            p.id = id;
            p.className = 'campo-error';
            p.dataset.errorCliente = '';
            campo.insertAdjacentElement('afterend', p);
            campo.setAttribute('aria-describedby', `${campo.getAttribute('aria-describedby') ?? ''} ${id}`.trim());
        }
        return p;
    }

    function revisar(campo) {
        if (!campo.id) return true;
        const vacio = campo.value.trim() === '';
        const servidor = document.getElementById(`${campo.id}-error`);
        if (vacio) {
            campo.setAttribute('aria-invalid', 'true');
            if (!servidor) mensaje(campo).textContent = 'Este campo es obligatorio.';
        } else if (!servidor) {
            campo.removeAttribute('aria-invalid');
            document.getElementById(`${campo.id}-error-cliente`)?.replaceChildren();
        }
        return !vacio;
    }

    form.addEventListener('focusout', e => {
        if (e.target.matches?.('[required]')) revisar(e.target);
    });
    form.addEventListener('input', e => {
        if (e.target.matches?.('[required][aria-invalid="true"]') && e.target.value.trim() !== '') revisar(e.target);
    });
    form.addEventListener('submit', e => {
        const faltan = obligatorios().filter(c => !revisar(c));
        if (faltan.length) {
            e.preventDefault();
            e.stopImmediatePropagation();
            faltan[0].focus();
        }
    });
}

// Evita registros duplicados: cuando un formulario POST se envía (y nadie lo
// canceló: validación, confirm()…), los envíos siguientes se ignoran y sus
// botones se ven ocupados. Escucha en document, después de los demás manejadores.
// Al volver con «Atrás» se libera.
export function evitarDobleEnvio() {
    const liberar = form => {
        delete form.dataset.enviando;
        form.removeAttribute('aria-busy');
        form.querySelectorAll('[type="submit"]').forEach(b => b.classList.remove('cursor-wait', 'opacity-70'));
    };

    document.addEventListener('submit', evento => {
        const form = evento.target;
        if (!(form instanceof HTMLFormElement) || form.method !== 'post' || form.target) return;
        if (form.dataset.enviando) {
            evento.preventDefault();
            return;
        }
        if (evento.defaultPrevented) return;
        form.dataset.enviando = '1';
        form.setAttribute('aria-busy', 'true');
        form.querySelectorAll('[type="submit"]').forEach(b => b.classList.add('cursor-wait', 'opacity-70'));
    });
    window.addEventListener('pageshow', () => document.querySelectorAll('form[data-enviando]').forEach(liberar));
}

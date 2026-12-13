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

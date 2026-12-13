// Campos numéricos sin flechas (type="text" con teclado numérico en el celular).
// Mientras se escribe solo se aceptan dígitos y, en decimales, un punto con
// hasta 2 decimales (la coma se toma como punto). Al salir del campo se avisa
// si el valor no es válido. El servidor valida igual: esto solo ayuda a escribir.
//
//   data-numero              decimal (montos y cantidades), 0 o más
//   data-numero="entero"     solo dígitos (por ejemplo, el año)
//   data-positivo            debe ser mayor a 0
//   data-desde / data-hasta  rango permitido
//   data-aviso-hasta         mensaje propio si pasa de data-hasta (ej. lo pendiente de una venta)
//
// Se usa delegación en el documento: también funciona en las filas que se
// agregan después (líneas de venta, compra, cotización y pedido).
const esNumero = elemento => elemento instanceof HTMLInputElement && elemento.matches('[data-numero]');

function limpiar(campo) {
    const entero = campo.dataset.numero === 'entero';
    let valor = campo.value.replace(',', '.').replace(entero ? /[^0-9]/g : /[^0-9.]/g, '');
    if (!entero) {
        const [parteEntera, ...resto] = valor.split('.');
        valor = resto.length ? `${parteEntera}.${resto.join('').slice(0, 2)}` : parteEntera;
    }
    return valor;
}

function problema(campo) {
    const texto = campo.value.trim();
    if (texto === '') return null; // si es obligatorio lo dice el servidor
    const numero = Number(texto);
    if (!Number.isFinite(numero)) {
        return campo.dataset.numero === 'entero' ? 'Escriba solo números.' : 'Escriba un número válido, por ejemplo 125.50.';
    }
    if ('positivo' in campo.dataset && numero <= 0) return 'Debe ser un número mayor a 0.';
    const desde = Number(campo.dataset.desde ?? -Infinity);
    const hasta = Number(campo.dataset.hasta ?? Infinity);
    if (numero > hasta && campo.dataset.avisoHasta) return campo.dataset.avisoHasta;
    if (numero < desde || numero > hasta) return `Debe estar entre ${campo.dataset.desde} y ${campo.dataset.hasta}.`;
    return null;
}

function aviso(campo) {
    let p = campo.parentElement.querySelector(':scope > [data-aviso-numero]');
    if (!p) {
        p = document.createElement('p');
        p.className = 'campo-error hidden';
        p.dataset.avisoNumero = '';
        p.id = `${campo.id || campo.name.replace(/\W+/g, '-')}-aviso`;
        p.setAttribute('aria-live', 'polite');
        campo.insertAdjacentElement('afterend', p);
    }
    return p;
}

function revisar(campo) {
    const mensaje = problema(campo);
    const p = aviso(campo);
    p.textContent = mensaje ?? '';
    p.classList.toggle('hidden', !mensaje);
    const descripcion = (campo.getAttribute('aria-describedby') ?? '').split(' ').filter(id => id && id !== p.id);
    if (mensaje) {
        campo.setAttribute('aria-invalid', 'true');
        descripcion.push(p.id);
    } else if (campo.dataset.numeroInvalido) {
        campo.removeAttribute('aria-invalid'); // solo si el aviso era nuestro
    }
    campo.setAttribute('aria-describedby', descripcion.join(' '));
    campo.dataset.numeroInvalido = mensaje ? '1' : '';
}

export function iniciarNumeros() {
    document.addEventListener('input', event => {
        const campo = event.target;
        if (!esNumero(campo)) return;
        const limpio = limpiar(campo);
        if (limpio !== campo.value) campo.value = limpio;
        if (campo.dataset.numeroInvalido) revisar(campo);
    });
    document.addEventListener('focusout', event => {
        if (esNumero(event.target)) revisar(event.target);
    });
}

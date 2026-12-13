// Formulario de vehículos: la marca filtra los modelos sugeridos y un modelo
// ya registrado fija el tipo. El servidor valida todo (también sin JavaScript).
const normalizar = texto => texto.trim().replace(/\s+/g, ' ').toLocaleLowerCase('es');

export function iniciarVehiculo(caja) {
    const catalogo = JSON.parse(caja.dataset.modelos || '[]');
    const marca = caja.querySelector('#marca');
    const modelo = caja.querySelector('#modelo');
    const tipo = caja.querySelector('#tipo_vehiculo_id');
    const lista = caja.querySelector('#modelos-registrados');
    const ayuda = caja.querySelector('[data-tipo-ayuda]');

    function sugerirModelos() {
        const deLaMarca = catalogo.filter(m => normalizar(m.marca) === normalizar(marca.value));
        // Con marca conocida, solo sus modelos; si no, todos con su marca como pista.
        lista.replaceChildren(...(deLaMarca.length ? deLaMarca : catalogo).map(m => new Option(deLaMarca.length ? '' : m.marca, m.modelo)));
    }

    function fijarTipo() {
        const registrado = catalogo.find(m => normalizar(m.marca) === normalizar(marca.value) && normalizar(m.modelo) === normalizar(modelo.value));
        if (registrado) tipo.value = String(registrado.tipo);
        tipo.disabled = Boolean(registrado); // un campo deshabilitado no se envía: el servidor usa el del modelo
        tipo.required = !registrado;
        ayuda.textContent = registrado
            ? 'Lo define el modelo registrado.'
            : (modelo.value.trim() ? 'Modelo nuevo: elija su tipo.' : 'Lo define el modelo; elíjalo solo si el modelo es nuevo.');
    }

    marca.addEventListener('input', () => { sugerirModelos(); fijarTipo(); });
    modelo.addEventListener('input', fijarTipo);
    sugerirModelos();
    fijarTipo();
}

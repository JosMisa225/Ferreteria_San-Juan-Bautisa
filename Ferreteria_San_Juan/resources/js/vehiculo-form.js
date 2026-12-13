// Formulario de vehículos, en orden: tipo → marca → modelo.
//  - El tipo filtra las marcas sugeridas (las que tienen modelos de ese tipo).
//  - La marca filtra los modelos sugeridos (de ese tipo y esa marca).
//  - Si se escribe un modelo ya registrado de otro tipo, se avisa y se usa el
//    tipo del modelo: el tipo pertenece al modelo, no a cada vehículo.
// Siempre se puede escribir una marca o un modelo nuevo. El servidor valida todo.
const normalizar = texto => (texto ?? '').trim().replace(/\s+/g, ' ').toLocaleLowerCase('es');

export function iniciarVehiculo(caja) {
    const catalogo = JSON.parse(caja.dataset.modelos || '[]');
    const nombresTipo = JSON.parse(caja.dataset.tipos || '{}');
    const tipo = caja.querySelector('#tipo_vehiculo_id');
    const marca = caja.querySelector('#marca');
    const modelo = caja.querySelector('#modelo');
    const listaMarcas = caja.querySelector('#marcas-registradas');
    const listaModelos = caja.querySelector('#modelos-registrados');
    const ayuda = caja.querySelector('[data-tipo-ayuda]');
    const todasLasMarcas = [...listaMarcas.options].map(o => o.value);

    const delTipo = () => (tipo.value ? catalogo.filter(m => String(m.tipo) === tipo.value) : catalogo);

    function sugerirMarcas() {
        const marcas = tipo.value ? [...new Set(delTipo().map(m => m.marca))] : todasLasMarcas;
        listaMarcas.replaceChildren(...marcas.sort((a, b) => a.localeCompare(b, 'es')).map(m => new Option(m)));
    }

    function sugerirModelos() {
        const deLaMarca = delTipo().filter(m => normalizar(m.marca) === normalizar(marca.value));
        const opciones = marca.value.trim() ? deLaMarca : delTipo();
        listaModelos.replaceChildren(...opciones.map(m => new Option(m.modelo, m.modelo)));
    }

    function revisarModelo() {
        const registrado = catalogo.find(m => normalizar(m.marca) === normalizar(marca.value) && normalizar(m.modelo) === normalizar(modelo.value));
        if (registrado && String(registrado.tipo) !== tipo.value) {
            tipo.value = String(registrado.tipo);
            sugerirMarcas();
            ayuda.textContent = `Este modelo ya está registrado como ${nombresTipo[registrado.tipo] ?? 'otro tipo'}: se usa ese tipo.`;
            return;
        }
        ayuda.textContent = registrado
            ? 'Modelo registrado.'
            : (modelo.value.trim() ? 'Modelo nuevo: se registra con este tipo.' : 'Filtra las marcas y modelos sugeridos.');
    }

    tipo.addEventListener('change', () => { sugerirMarcas(); sugerirModelos(); revisarModelo(); });
    marca.addEventListener('input', () => { sugerirModelos(); revisarModelo(); });
    modelo.addEventListener('input', revisarModelo);
    sugerirMarcas();
    sugerirModelos();
    revisarModelo();
}

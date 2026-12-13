// Foto del producto: vista previa al elegir el archivo y aviso si no es JPG,
// PNG o WebP o si pasa de 2 MB (el servidor aplica las mismas reglas).
const TIPOS = ['image/jpeg', 'image/png', 'image/webp'];
const MAXIMO = 2 * 1024 * 1024;

export function iniciarImagenProducto(caja) {
    const entrada = caja.querySelector('input[type=file]');
    const vista = caja.querySelector('[data-vista]');
    const vacio = caja.querySelector('[data-vacio]');
    const nombre = caja.querySelector('[data-nombre-archivo]');
    const error = caja.querySelector('[data-error-imagen]');
    const quitar = caja.querySelector('input[name=quitar_imagen]');
    const original = vista?.getAttribute('src') ?? '';
    let url = null;

    function mostrar(src) {
        if (src) {
            vista.src = src;
            vista.hidden = false;
            vacio.hidden = true;
        } else {
            vista.hidden = true;
            vacio.hidden = false;
        }
    }

    entrada.addEventListener('change', () => {
        if (url) URL.revokeObjectURL(url);
        url = null;
        error.textContent = '';
        entrada.removeAttribute('aria-invalid');
        const archivo = entrada.files[0];
        if (!archivo) {
            nombre.textContent = '';
            mostrar(original);
            return;
        }
        const problema = !TIPOS.includes(archivo.type) ? 'La foto debe ser JPG, PNG o WebP.'
            : archivo.size > MAXIMO ? 'La foto pesa más de 2 MB.' : '';
        if (problema) {
            error.textContent = problema;
            entrada.setAttribute('aria-invalid', 'true');
            entrada.value = '';
            nombre.textContent = '';
            mostrar(original);
            return;
        }
        url = URL.createObjectURL(archivo);
        nombre.textContent = archivo.name;
        if (quitar) quitar.checked = false;
        mostrar(url);
    });

    quitar?.addEventListener('change', () => {
        vista.classList.toggle('opacity-30', quitar.checked);
        vista.classList.toggle('grayscale', quitar.checked);
    });
}

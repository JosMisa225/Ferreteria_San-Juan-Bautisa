// Inicio de sesión (auth/login.blade.php): ver u ocultar la contraseña, aviso de
// Bloq Mayús, validación al salir de cada campo, estado de carga al enviar y el
// toast temporal de «sesión cerrada».
// Solo ayuda al usuario: el servidor (LoginRequest) sigue validando todo.

const CORREO = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

function mensaje(campo) {
    const valor = campo.value.trim();
    if (campo.name === 'email') {
        if (valor === '') return 'Escriba su correo electrónico.';
        if (!CORREO.test(valor)) return 'Escriba un correo válido, por ejemplo nombre@ferreteria.hn.';
    }
    if (campo.name === 'password' && campo.value === '') return 'Escriba su contraseña.';
    return '';
}

function mostrarError(campo, texto) {
    const error = document.getElementById(`${campo.id}-error`);
    error.querySelector('[data-texto]').textContent = texto;
    error.hidden = texto === '';
    if (texto) campo.setAttribute('aria-invalid', 'true');
    else campo.removeAttribute('aria-invalid');
}

export function iniciarLogin(form) {
    const campos = [form.elements.email, form.elements.password];
    const boton = form.querySelector('[data-entrar]');
    const estado = form.querySelector('[data-estado-envio]');
    const credenciales = document.getElementById('credenciales-error');

    // Valida al salir del campo; mientras corrige, el error se quita en cuanto el valor es válido.
    for (const campo of campos) {
        campo.addEventListener('blur', () => {
            if (campo.value !== '' || campo.hasAttribute('aria-invalid')) mostrarError(campo, mensaje(campo));
        });
        campo.addEventListener('input', () => {
            if (credenciales) credenciales.hidden = true;
            if (campo.hasAttribute('aria-invalid') && mensaje(campo) === '') mostrarError(campo, '');
        });
    }

    // Ver u ocultar la contraseña (botón con aria-pressed; funciona con Enter y Espacio).
    const clave = form.elements.password;
    const ver = form.querySelector('[data-ver-clave]');
    ver.hidden = false;
    ver.addEventListener('click', () => {
        const visible = clave.type === 'password';
        clave.type = visible ? 'text' : 'password';
        ver.setAttribute('aria-pressed', String(visible));
        ver.setAttribute('aria-label', visible ? 'Ocultar contraseña' : 'Mostrar contraseña');
        ver.querySelector('[data-icono-ver]').classList.toggle('hidden', visible);
        ver.querySelector('[data-icono-ocultar]').classList.toggle('hidden', !visible);
    });

    // Aviso de Bloq Mayús mientras escribe la contraseña.
    const mayus = document.getElementById('password-mayus');
    const revisarMayus = evento => {
        if (typeof evento.getModifierState === 'function') mayus.hidden = !evento.getModifierState('CapsLock');
    };
    clave.addEventListener('keydown', revisarMayus);
    clave.addEventListener('keyup', revisarMayus);
    clave.addEventListener('blur', () => { mayus.hidden = true; });

    form.addEventListener('submit', evento => {
        if (boton.disabled) {
            evento.preventDefault(); // ya se está enviando
            return;
        }
        let primero = null;
        for (const campo of campos) {
            const texto = mensaje(campo);
            mostrarError(campo, texto);
            if (texto && !primero) primero = campo;
        }
        if (primero) {
            evento.preventDefault();
            primero.focus();
            return;
        }
        // La contraseña vuelve a ocultarse para que el navegador no la guarde como texto visible.
        if (clave.type === 'text') ver.click();
        boton.disabled = true;
        boton.setAttribute('aria-busy', 'true');
        boton.querySelector('[data-cargando]').classList.remove('hidden');
        boton.querySelector('[data-texto-boton]').textContent = 'Verificando…';
        estado.textContent = 'Verificando sus credenciales…';
    });

    // Al volver con «Atrás», el botón no debe quedar bloqueado.
    window.addEventListener('pageshow', () => {
        boton.disabled = false;
        boton.removeAttribute('aria-busy');
        boton.querySelector('[data-cargando]').classList.add('hidden');
        boton.querySelector('[data-texto-boton]').textContent = 'Entrar';
    });
}

// Toast de aviso (p. ej. «Sesión cerrada correctamente.»): se va solo a los 5 s
// o con su botón. Si el puntero o el foco están encima, espera a que salgan.
export function iniciarToast(toast) {
    let temporizador;
    const cerrar = () => {
        toast.classList.add('opacity-0');
        setTimeout(() => toast.remove(), 200);
    };
    const programar = () => {
        clearTimeout(temporizador);
        temporizador = setTimeout(cerrar, 5000);
    };
    toast.querySelector('[data-cerrar-toast]').addEventListener('click', cerrar);
    toast.addEventListener('mouseenter', () => clearTimeout(temporizador));
    toast.addEventListener('mouseleave', programar);
    toast.addEventListener('focusin', () => clearTimeout(temporizador));
    toast.addEventListener('focusout', programar);
    programar();
}

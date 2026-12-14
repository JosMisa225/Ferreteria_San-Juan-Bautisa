import './bootstrap';
import { iniciarListado } from './listado-dinamico';
import { iniciarLineas } from './cotizacion-lineas';
import { iniciarPedido } from './pedido-form';
import { iniciarVehiculo } from './vehiculo-form';
import { iniciarRuta } from './ruta-form';
import { iniciarPos } from './pos';
import { iniciarAjuste } from './ajuste-form';
import { iniciarPago } from './pago';
import { iniciarTelefonos } from './telefonos';
import { iniciarDialogos } from './dialogos';
import { iniciarNumeros } from './numeros';
import { iniciarProducto } from './producto-form';
import { iniciarEmpleado } from './empleado-form';
import { iniciarLogin, iniciarToast } from './login';
import { iniciarReporte } from './reporte';
import { iniciarMenuLateral } from './menu-lateral';
import { evitarDobleEnvio, iniciarFormulario } from './formulario';
import { iniciarImagenProducto } from './imagen-producto';
import { iniciarSeleccionMultiple } from './seleccion-multiple';
import { iniciarSeleccionLista } from './seleccion-lista';
import './buscador';

document.querySelectorAll('[data-list-form]').forEach(iniciarListado);
document.querySelectorAll('[data-form-cotizacion], [data-form-venta], [data-form-compra]').forEach(iniciarLineas);
document.querySelectorAll('[data-form-pedido]').forEach(iniciarPedido);
document.querySelectorAll('[data-form-vehiculo]').forEach(iniciarVehiculo);
document.querySelectorAll('[data-form-producto]').forEach(iniciarProducto);
document.querySelectorAll('[data-form-empleado]').forEach(iniciarEmpleado);
document.querySelectorAll('[data-form-login]').forEach(iniciarLogin);
document.querySelectorAll('[data-toast]').forEach(iniciarToast);
document.querySelectorAll('[data-form-reporte]').forEach(iniciarReporte);
document.querySelectorAll('[data-form-ruta]').forEach(iniciarRuta);
document.querySelectorAll('[data-pos]').forEach(iniciarPos);
document.querySelectorAll('[data-form-ajuste]').forEach(iniciarAjuste);
document.querySelectorAll('[data-pago]').forEach(iniciarPago);
document.querySelectorAll('[data-telefonos]').forEach(iniciarTelefonos);
iniciarDialogos();
iniciarMenuLateral();
document.querySelectorAll('form[data-validar]').forEach(iniciarFormulario);
document.querySelectorAll('[data-imagen-producto]').forEach(iniciarImagenProducto);
document.querySelectorAll('[data-seleccion-multiple]').forEach(iniciarSeleccionMultiple);
document.querySelectorAll('[data-lista-chips]').forEach(iniciarSeleccionLista);
iniciarNumeros();
evitarDobleEnvio();

// Diálogos simples (x-dialogo-motivo): un botón [data-abrir-dialogo="id"] los abre.
document.querySelectorAll('[data-abrir-dialogo]').forEach(boton => {
    const dialogo = document.getElementById(boton.dataset.abrirDialogo);
    if (!dialogo) return;
    boton.addEventListener('click', () => {
        dialogo.showModal();
        dialogo.querySelector('textarea, input:not([type=hidden])')?.focus();
    });
});
document.querySelectorAll('dialog[id]').forEach(dialogo => {
    dialogo.querySelectorAll('[data-cerrar]').forEach(b => b.addEventListener('click', () => dialogo.close()));
    if (dialogo.hasAttribute('data-abrir-al-cargar')) dialogo.showModal();
});

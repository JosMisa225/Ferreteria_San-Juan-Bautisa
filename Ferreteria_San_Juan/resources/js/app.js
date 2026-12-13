import './bootstrap';
import { iniciarListado } from './listado-dinamico';
import { iniciarLineas } from './cotizacion-lineas';
import { iniciarPedido } from './pedido-form';
import { iniciarTelefonos } from './telefonos';

document.querySelectorAll('[data-list-form]').forEach(iniciarListado);
document.querySelectorAll('[data-form-cotizacion], [data-form-venta], [data-form-compra]').forEach(iniciarLineas);
document.querySelectorAll('[data-form-pedido]').forEach(iniciarPedido);
document.querySelectorAll('[data-telefonos]').forEach(iniciarTelefonos);

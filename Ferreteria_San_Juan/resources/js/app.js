import './bootstrap';
import { iniciarListado } from './listado-dinamico';
import { iniciarLineas } from './cotizacion-lineas';

document.querySelectorAll('[data-list-form]').forEach(iniciarListado);
document.querySelectorAll('[data-form-cotizacion], [data-form-venta], [data-form-compra]').forEach(iniciarLineas);

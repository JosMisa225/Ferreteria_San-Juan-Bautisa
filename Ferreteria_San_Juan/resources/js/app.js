import './bootstrap';
import { iniciarListado } from './listado-dinamico';
import { iniciarCotizacion } from './cotizacion-lineas';

document.querySelectorAll('[data-list-form]').forEach(iniciarListado);
document.querySelectorAll('[data-form-cotizacion]').forEach(iniciarCotizacion);

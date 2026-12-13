import './bootstrap';
import { iniciarListado } from './listado-dinamico';
import { iniciarLineas } from './cotizacion-lineas';
import { iniciarPedido } from './pedido-form';
import { iniciarVehiculo } from './vehiculo-form';
import { iniciarRuta } from './ruta-form';
import { iniciarTelefonos } from './telefonos';
import { iniciarDialogos } from './dialogos';
import './buscador';

document.querySelectorAll('[data-list-form]').forEach(iniciarListado);
document.querySelectorAll('[data-form-cotizacion], [data-form-venta], [data-form-compra]').forEach(iniciarLineas);
document.querySelectorAll('[data-form-pedido]').forEach(iniciarPedido);
document.querySelectorAll('[data-form-vehiculo]').forEach(iniciarVehiculo);
document.querySelectorAll('[data-form-ruta]').forEach(iniciarRuta);
document.querySelectorAll('[data-telefonos]').forEach(iniciarTelefonos);
iniciarDialogos();

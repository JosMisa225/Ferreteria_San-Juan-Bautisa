<?php

/*
| Datos del administrador inicial que crea el seeder.
| Los valores reales van en .env (nunca en el repositorio).
*/
return [
    // Nombre del negocio que se muestra en las pantallas.
    'nombre' => 'Ferretería San Juan Bautista',

    // Datos del negocio que se imprimen en las facturas.
    'emisor' => [
        'rtn' => env('NEGOCIO_RTN'),
        'direccion' => env('NEGOCIO_DIRECCION'),
        'telefono' => env('NEGOCIO_TELEFONO'),
        'correo' => env('NEGOCIO_CORREO'),
    ],

    /*
    | ISV (Impuesto Sobre Ventas) de Honduras. Los precios de los productos
    | NO lo incluyen: se suma al subtotal de cada venta.
    */
    'isv' => 0.15,

    'admin' => [
        'usuario' => env('ADMIN_USUARIO', 'admin'),
        'email' => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
        'nombre' => env('ADMIN_NOMBRE', 'Administrador'),
        'apellido' => env('ADMIN_APELLIDO', 'del Sistema'),
        'dni' => env('ADMIN_DNI'),
    ],

    /*
    | Quién puede ir en una ruta, según su cargo (nombres de la tabla cargos).
    | El bodeguero se queda en bodega; el ayudante va a cargar y descargar.
    */
    'rutas' => [
        'cargos_conductor' => ['Conductor'],
        // Solo repartidores: los ayudantes trabajan en bodega (cargan y descargan), no salen en ruta.
        'cargos_repartidor' => ['Repartidor'],
    ],

    /*
    | Motivos de los ajustes de inventario. El ajuste se registra contando lo
    | que hay realmente; el sistema calcula la diferencia. Con «Otro» el
    | detalle es obligatorio.
    */
    'motivos_ajuste' => [
        'Conteo físico',
        'Producto dañado',
        'Merma o desperdicio',
        'Robo o extravío',
        'Devolución sin factura',
        'Existencia inicial',
        'Otro',
    ],

    // Contraseña de las cuentas de prueba (solo local). Vacía: no se crean.
    'cuentas_prueba_password' => env('CUENTAS_PRUEBA_PASSWORD'),
];

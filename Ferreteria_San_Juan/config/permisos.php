<?php

/*
| Qué puede usar cada rol, por nombre de ruta (el mismo en la web y en la API,
| sin el prefijo "api."). "ventas.*" es todo el módulo.
|
| Lo que no aparece aquí está prohibido: un módulo nuevo solo lo ve el
| Administrador hasta que se agregue. El Administrador puede todo.
*/
return [
    // Rutas que puede usar cualquier cuenta con acceso.
    'todos' => ['dashboard', 'panel', 'me', 'logout'],

    'roles' => [
        'Cajero/Vendedor' => [
            'ventas.index', 'ventas.show', 'ventas.factura', 'ventas.factura-pdf', 'ventas.create', 'ventas.store', // no edita, anula ni elimina
            'buscar.clientes', 'buscar.productos', 'buscar.catalogo', 'buscar.direcciones',
            'cotizaciones.*', 'clientes.*', 'direcciones.*', 'pedidos.*',
            'productos.index', 'productos.show', 'productos.imagen',
            'rutas.index', 'rutas.show', 'rutas.catalogos',
            'vehiculos.index', 'vehiculos.show', 'vehiculos.catalogos',
        ],

        // Prepara pedidos y organiza el reparto. Productos solo los consulta:
        // productos, compras, proveedores y Kardex son del Administrador.
        'Bodeguero' => [
            'buscar.productos', 'buscar.catalogo',
            'productos.index', 'productos.show', 'productos.imagen',
            'rutas.*', 'vehiculos.*',
            'clientes.index', 'clientes.show', 'direcciones.index', 'direcciones.show',
            'pedidos.index', 'pedidos.show', 'pedidos.catalogos', 'pedidos.preparar', 'pedidos.regresar', 'pedidos.ruta', 'pedidos.ruta-nueva',
        ],

        // Conductores y repartidores: solo ven las rutas en que van o han ido
        // y sus pedidos (filtro en Ruta y Pedido), y marcan cómo terminó la entrega.
        'Repartidor' => [
            'rutas.index', 'rutas.show',
            'pedidos.show', 'pedidos.entregar', 'pedidos.devolver',
        ],
    ],

    /*
    | Qué rol puede tener la cuenta de un empleado según su cargo. Un cargo que
    | no aparece aquí no puede tener cuenta.
    */
    'roles_por_cargo' => [
        'Administrador' => ['Administrador'],
        'Cajero' => ['Cajero/Vendedor'],
        'Vendedor' => ['Cajero/Vendedor'],
        'Bodeguero' => ['Bodeguero'],
        'Conductor' => ['Repartidor'],
        'Repartidor' => ['Repartidor'],
    ],
];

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
            'ventas.index', 'ventas.show', 'ventas.factura', 'ventas.create', 'ventas.store', // no edita, anula ni elimina
            'buscar.clientes', 'buscar.productos', 'buscar.catalogo', 'buscar.direcciones',
            'cotizaciones.*', 'clientes.*', 'direcciones.*', 'pedidos.*',
            'productos.index', 'productos.show', 'productos.imagen',
            'rutas.index', 'rutas.show', 'rutas.catalogos',
            'vehiculos.index', 'vehiculos.show', 'vehiculos.catalogos',
        ],

        'Bodeguero' => [
            'buscar.productos', 'buscar.catalogo', 'buscar.proveedores',
            'productos.*', 'compras.*', 'proveedores.*', 'inventario.*', 'rutas.*', 'vehiculos.*',
            'clientes.index', 'clientes.show', 'direcciones.index', 'direcciones.show',
            'pedidos.index', 'pedidos.show', 'pedidos.catalogos', 'pedidos.preparar', 'pedidos.regresar', 'pedidos.ruta',
        ],
    ],
];

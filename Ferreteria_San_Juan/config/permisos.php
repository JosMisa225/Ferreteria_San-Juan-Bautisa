<?php

/*
| Qué puede usar cada rol, por nombre de ruta (el mismo en la web y en la API,
| sin el prefijo "api."). "ventas.*" es todo el módulo.
|
| Lo que no aparece aquí está prohibido: un módulo nuevo solo lo ve el
| Administrador hasta que se agregue. El Administrador puede todo.
|
| Pedidos: además del permiso de la ruta, Pedido::rolPuede() decide quién
| prepara y entrega según el tipo de entrega (ver allí).
*/
return [
    // Rutas que puede usar cualquier cuenta con acceso.
    'todos' => ['dashboard', 'panel', 'me', 'logout'],

    'roles' => [
        // Atiende el mostrador: vende, cotiza, registra clientes y pedidos.
        // Los pedidos a domicilio los manda a bodega: no prepara ni asigna rutas.
        // Los de retiro en tienda (cosas pequeñas) sí puede prepararlos y entregarlos.
        // No elimina ni restaura clientes, cotizaciones ni pedidos: un pedido se cancela
        // (queda el motivo); la papelera es del Administrador.
        'Cajero' => [
            'ventas.index', 'ventas.show', 'ventas.factura', 'ventas.factura-pdf', 'ventas.create', 'ventas.store', // no edita, anula ni elimina
            'buscar.clientes', 'buscar.productos', 'buscar.catalogo', 'buscar.direcciones',
            'cotizaciones.index', 'cotizaciones.show', 'cotizaciones.create', 'cotizaciones.store',
            'cotizaciones.edit', 'cotizaciones.update', 'cotizaciones.imprimir', 'cotizaciones.pdf',
            'clientes.index', 'clientes.show', 'clientes.create', 'clientes.store', 'clientes.edit', 'clientes.update',
            'direcciones.*',
            'pedidos.index', 'pedidos.show', 'pedidos.catalogos', 'pedidos.create', 'pedidos.store', 'pedidos.edit', 'pedidos.update',
            'pedidos.cancelar',
            'pedidos.preparar', 'pedidos.regresar', 'pedidos.entregar', // solo retiro en tienda
            'productos.index', 'productos.show', 'productos.imagen',
            'rutas.index', 'rutas.show',
            'vehiculos.index', 'vehiculos.show',
        ],

        // Se queda en bodega: prepara pedidos, arma las rutas, las inicia y las
        // finaliza cuando el camión regresa. Entrega en tienda (arena, varilla).
        // Recibe la mercadería (compras) y hace ajustes de inventario (merma,
        // conteo): los registra y consulta, pero no los edita ni elimina.
        // Productos solo los consulta; vehículos también (no los registra).
        // Las rutas las cancela; eliminarlas es del Administrador.
        'Bodeguero' => [
            'buscar.productos', 'buscar.catalogo', 'buscar.proveedores',
            'productos.index', 'productos.show', 'productos.imagen',
            'compras.index', 'compras.show', 'compras.create', 'compras.store',
            'inventario.index', 'inventario.show', 'inventario.create', 'inventario.store',
            'rutas.index', 'rutas.show', 'rutas.catalogos', 'rutas.disponibilidad', 'rutas.create', 'rutas.store',
            'rutas.edit', 'rutas.update', 'rutas.iniciar', 'rutas.finalizar', 'rutas.cancelar',
            'vehiculos.index', 'vehiculos.show',
            'clientes.index', 'clientes.show',
            'pedidos.index', 'pedidos.show', 'pedidos.catalogos', 'pedidos.preparar', 'pedidos.regresar',
            'pedidos.ruta', 'pedidos.ruta-nueva', 'pedidos.entregar', // entregar: solo retiro en tienda
        ],

        // Conductores y repartidores: salen con el camión. Solo ven las rutas en
        // que van o han ido y sus pedidos (filtro en Ruta y Pedido), y marcan
        // cada entrega: entregado o no recibido. Basta con que lo marque uno.
        'Repartidor' => [
            'rutas.index', 'rutas.show',
            'pedidos.show', 'pedidos.entregar', 'pedidos.no-recibido',
        ],
    ],

    /*
    | Rol de la cuenta según el cargo del empleado. El rol no se elige: sale de
    | aquí. Un cargo que no aparece (Vendedor, Ayudante) no puede tener cuenta.
    */
    'rol_por_cargo' => [
        'Administrador' => 'Administrador',
        'Cajero' => 'Cajero',
        'Bodeguero' => 'Bodeguero',
        'Conductor' => 'Repartidor',
        'Repartidor' => 'Repartidor',
    ],
];

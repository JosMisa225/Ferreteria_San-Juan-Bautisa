<?php

/*
| Datos del administrador inicial que crea el seeder.
| Los valores reales van en .env (nunca en el repositorio).
*/
return [
    'admin' => [
        'usuario' => env('ADMIN_USUARIO', 'admin'),
        'email' => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
        'nombre' => env('ADMIN_NOMBRE', 'Administrador'),
        'apellido' => env('ADMIN_APELLIDO', 'del Sistema'),
        'dni' => env('ADMIN_DNI'),
    ],
];

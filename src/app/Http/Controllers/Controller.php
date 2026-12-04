<?php

namespace App\Http\Controllers;

use OpenApi\Attributes as OA;

#[OA\Info(
    version: '1.0.0',
    title: 'TODO List API',
    description: 'API REST simple para gestionar una lista de tareas (CRUD).'
)]
#[OA\Server(url: '/', description: 'Servidor actual')]
#[OA\Tag(name: 'Tasks', description: 'Operaciones CRUD sobre tareas')]
abstract class Controller
{
    //
}

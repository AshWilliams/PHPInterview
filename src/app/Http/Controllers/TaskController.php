<?php

namespace App\Http\Controllers;

use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'TaskCreate',
    required: ['title'],
    properties: [
        new OA\Property(property: 'title', type: 'string', maxLength: 255, example: 'Comprar leche'),
        new OA\Property(property: 'description', type: 'string', nullable: true, example: 'Leche sin lactosa'),
        new OA\Property(property: 'completed', type: 'boolean', example: false),
    ]
)]
#[OA\Schema(
    schema: 'TaskUpdate',
    properties: [
        new OA\Property(property: 'title', type: 'string', maxLength: 255, example: 'Comprar pan'),
        new OA\Property(property: 'description', type: 'string', nullable: true),
        new OA\Property(property: 'completed', type: 'boolean', example: true),
    ]
)]
#[OA\Schema(
    schema: 'ValidationError',
    properties: [
        new OA\Property(property: 'message', type: 'string', example: 'The title field is required.'),
        new OA\Property(property: 'errors', type: 'object', example: ['title' => ['The title field is required.']]),
    ]
)]
class TaskController extends Controller
{
    #[OA\Get(
        path: '/api/tasks',
        operationId: 'listTasks',
        summary: 'Lista todas las tareas',
        tags: ['Tasks'],
        parameters: [
            new OA\Parameter(name: 'completed', in: 'query', required: false, description: 'Filtra por estado', schema: new OA\Schema(type: 'boolean')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Listado de tareas',
                content: new OA\JsonContent(type: 'array', items: new OA\Items(ref: '#/components/schemas/Task'))
            ),
        ]
    )]
    public function index(Request $request): JsonResponse
    {
        $query = Task::query()->orderBy('id');

        if ($request->has('completed')) {
            $query->where('completed', $request->boolean('completed'));
        }

        return response()->json($query->get());
    }

    #[OA\Post(
        path: '/api/tasks',
        operationId: 'createTask',
        summary: 'Crea una tarea',
        tags: ['Tasks'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(ref: '#/components/schemas/TaskCreate')
        ),
        responses: [
            new OA\Response(response: 201, description: 'Tarea creada', content: new OA\JsonContent(ref: '#/components/schemas/Task')),
            new OA\Response(response: 422, description: 'Error de validación', content: new OA\JsonContent(ref: '#/components/schemas/ValidationError')),
        ]
    )]
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'completed' => ['sometimes', 'boolean'],
        ]);

        $task = Task::create($data)->refresh();

        return response()->json($task, 201);
    }

    #[OA\Get(
        path: '/api/tasks/{id}',
        operationId: 'getTask',
        summary: 'Obtiene una tarea por id',
        tags: ['Tasks'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Tarea encontrada', content: new OA\JsonContent(ref: '#/components/schemas/Task')),
            new OA\Response(response: 404, description: 'Tarea no encontrada'),
        ]
    )]
    public function show(Task $task): JsonResponse
    {
        return response()->json($task);
    }

    #[OA\Put(
        path: '/api/tasks/{id}',
        operationId: 'updateTask',
        summary: 'Actualiza una tarea (también acepta PATCH)',
        tags: ['Tasks'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(ref: '#/components/schemas/TaskUpdate')
        ),
        responses: [
            new OA\Response(response: 200, description: 'Tarea actualizada', content: new OA\JsonContent(ref: '#/components/schemas/Task')),
            new OA\Response(response: 404, description: 'Tarea no encontrada'),
            new OA\Response(response: 422, description: 'Error de validación', content: new OA\JsonContent(ref: '#/components/schemas/ValidationError')),
        ]
    )]
    public function update(Request $request, Task $task): JsonResponse
    {
        $data = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string'],
            'completed' => ['sometimes', 'boolean'],
        ]);

        $task->update($data);

        return response()->json($task->refresh());
    }

    #[OA\Delete(
        path: '/api/tasks/{id}',
        operationId: 'deleteTask',
        summary: 'Elimina una tarea',
        tags: ['Tasks'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 204, description: 'Tarea eliminada'),
            new OA\Response(response: 404, description: 'Tarea no encontrada'),
        ]
    )]
    public function destroy(Task $task): JsonResponse
    {
        $task->delete();

        return response()->json(null, 204);
    }
}

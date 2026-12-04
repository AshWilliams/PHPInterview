<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Task',
    required: ['id', 'title', 'completed'],
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'title', type: 'string', example: 'Comprar leche'),
        new OA\Property(property: 'description', type: 'string', nullable: true, example: 'Leche sin lactosa'),
        new OA\Property(property: 'completed', type: 'boolean', example: false),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time', nullable: true),
    ]
)]
class Task extends Model
{
    protected $fillable = ['title', 'description', 'completed'];

    protected $casts = [
        'completed' => 'boolean',
    ];
}

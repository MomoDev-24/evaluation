<?php

namespace App\Http\Controllers\Api;

use App\Enums\TaskStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateTaskStatusRequest;
use App\Http\Resources\TaskResource;
use App\Models\Task;
use App\Services\TaskService;

class TaskStatusController extends Controller
{
    /** PATCH /api/tasks/{task}/status (droits vérifiés par UpdateTaskStatusRequest::authorize). */
    public function update(UpdateTaskStatusRequest $request, Task $task, TaskService $tasks): TaskResource
    {
        $status = TaskStatus::from($request->validated('status'));

        return new TaskResource($tasks->changeStatus($task, $status));
    }
}

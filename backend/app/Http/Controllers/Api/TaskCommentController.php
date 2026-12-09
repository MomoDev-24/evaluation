<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTaskCommentRequest;
use App\Http\Resources\TaskCommentResource;
use App\Models\Task;
use App\Services\TaskService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class TaskCommentController extends Controller
{
    /** GET /api/tasks/{task}/comments : du plus ancien au plus récent. */
    public function index(Task $task): AnonymousResourceCollection
    {
        Gate::authorize('view', $task);

        return TaskCommentResource::collection(
            $task->comments()->oldest()->oldest('id')->with('author')->get(),
        );
    }

    /** POST /api/tasks/{task}/comments (droits vérifiés par StoreTaskCommentRequest::authorize). */
    public function store(StoreTaskCommentRequest $request, Task $task, TaskService $tasks): JsonResponse
    {
        $comment = $tasks->addComment($task, $request->user(), $request->validated('body'));

        return (new TaskCommentResource($comment))->response()->setStatusCode(201);
    }
}

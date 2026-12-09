<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\IndexTaskRequest;
use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Http\Resources\TaskResource;
use App\Models\Task;
use App\Services\TaskService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class TaskController extends Controller
{
    public const PER_PAGE = 15;

    public function __construct(private readonly TaskService $tasks) {}

    /** GET /api/tasks : tâches visibles par l'utilisateur, filtrées, 15 par page. */
    public function index(IndexTaskRequest $request): AnonymousResourceCollection
    {
        $user = $request->user();

        $tasks = Task::query()
            ->visibleTo($user)
            ->filter($request->validated(), $user)
            ->with(TaskService::RELATIONS)
            ->withCount('comments')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return TaskResource::collection($tasks);
    }

    /** POST /api/tasks */
    public function store(StoreTaskRequest $request): JsonResponse
    {
        Gate::authorize('create', Task::class);

        $task = $this->tasks->create($request->user(), $request->validated());

        return (new TaskResource($task))->response()->setStatusCode(201);
    }

    /** GET /api/tasks/{task} : détail avec ses commentaires. */
    public function show(Task $task): TaskResource
    {
        Gate::authorize('view', $task);

        $task->load([...TaskService::RELATIONS, 'comments' => fn ($q) => $q->oldest()->with('author')])
            ->loadCount('comments');

        return new TaskResource($task);
    }

    /** PUT|PATCH /api/tasks/{task} (droits vérifiés par UpdateTaskRequest::authorize). */
    public function update(UpdateTaskRequest $request, Task $task): TaskResource
    {
        return new TaskResource($this->tasks->update($task, $request->validated()));
    }

    /** DELETE /api/tasks/{task} */
    public function destroy(Task $task): Response
    {
        Gate::authorize('delete', $task);

        $task->delete();

        return response()->noContent();
    }
}

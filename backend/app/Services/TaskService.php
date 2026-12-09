<?php

namespace App\Services;

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\User;

/**
 * Opérations métier sur les tâches. Les données reçues sont déjà validées
 * (FormRequest) et les droits déjà vérifiés (TaskPolicy).
 */
class TaskService
{
    /** Relations chargées pour toute réponse décrivant une tâche. */
    public const RELATIONS = ['category', 'creator', 'assignee'];

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $creator, array $data): Task
    {
        $task = new Task($data);
        $task->creator()->associate($creator);
        $task->save();

        return $this->fresh($task);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Task $task, array $data): Task
    {
        $task->update($data);

        return $this->fresh($task);
    }

    public function changeStatus(Task $task, TaskStatus $status): Task
    {
        $task->update(['status' => $status]);

        return $this->fresh($task);
    }

    public function addComment(Task $task, User $author, string $body): TaskComment
    {
        return $task->comments()
            ->create(['user_id' => $author->id, 'body' => $body])
            ->load('author');
    }

    private function fresh(Task $task): Task
    {
        return $task->refresh()->load(self::RELATIONS)->loadCount('comments');
    }
}

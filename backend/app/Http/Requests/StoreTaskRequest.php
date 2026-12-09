<?php

namespace App\Http\Requests;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Http\Requests\Concerns\HasTaskMessages;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Création d'une tâche. Le créateur n'est pas un champ : il est fixé
 * par le contrôleur à partir de l'utilisateur connecté.
 */
class StoreTaskRequest extends FormRequest
{
    use HasTaskMessages;

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'due_date' => ['nullable', 'date', 'after_or_equal:today'],
            'priority' => ['sometimes', Rule::enum(TaskPriority::class)],
            'status' => ['sometimes', Rule::enum(TaskStatus::class)],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'assignee_id' => ['nullable', 'integer', 'exists:users,id'],
        ];
    }
}

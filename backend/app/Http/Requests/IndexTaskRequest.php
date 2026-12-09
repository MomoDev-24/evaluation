<?php

namespace App\Http\Requests;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Paramètres de la liste : filtres du sujet (status, priority, search)
 * et filtres / tri supplémentaires.
 */
class IndexTaskRequest extends FormRequest
{
    public function rules(): array
    {
        $sortable = collect(Task::SORTABLE)->flatMap(fn ($c) => [$c, "-{$c}"])->all();

        return [
            'status' => ['sometimes', 'nullable', Rule::enum(TaskStatus::class)],
            'priority' => ['sometimes', 'nullable', Rule::enum(TaskPriority::class)],
            'search' => ['sometimes', 'nullable', 'string', 'max:255'],
            'category_id' => ['sometimes', 'nullable', 'integer'],
            'assignee_id' => ['sometimes', 'nullable', 'regex:/^(me|\d+)$/'],
            'sort' => ['sometimes', 'nullable', Rule::in($sortable)],
            'page' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'status.enum' => 'Statut inconnu.',
            'priority.enum' => 'Priorité inconnue.',
            'assignee_id.regex' => 'assignee_id doit être un identifiant ou « me ».',
            'sort.in' => 'Tri non autorisé.',
        ];
    }
}

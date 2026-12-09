<?php

namespace App\Http\Requests;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Http\Requests\Concerns\HasTaskMessages;
use App\Models\Task;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Modification (PUT ou PATCH) : seuls les champs envoyés sont validés et modifiés.
 */
class UpdateTaskRequest extends FormRequest
{
    use HasTaskMessages;

    /**
     * Les droits sont vérifiés avant la validation : un membre qui ne voit pas
     * la tâche reçoit 404 même si les données envoyées sont invalides.
     */
    public function authorize(): Response
    {
        return Gate::inspect('update', $this->route('task'));
    }

    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string'],
            'due_date' => ['sometimes', 'nullable', 'date', ...$this->dueDateRule()],
            'priority' => ['sometimes', Rule::enum(TaskPriority::class)],
            'status' => ['sometimes', Rule::enum(TaskStatus::class)],
            'category_id' => ['sometimes', 'required', 'integer', 'exists:categories,id'],
            'assignee_id' => ['sometimes', 'nullable', 'integer', 'exists:users,id'],
        ];
    }

    /**
     * Le sujet interdit une date passée à la création. En modification, une tâche
     * déjà en retard reste modifiable sans changer sa date ; seule une nouvelle
     * date doit être aujourd'hui ou plus tard.
     *
     * @return list<string>
     */
    private function dueDateRule(): array
    {
        /** @var Task $task */
        $task = $this->route('task');

        return $this->input('due_date') === $task->due_date?->toDateString()
            ? []
            : ['after_or_equal:today'];
    }
}

<?php

namespace App\Http\Requests;

use App\Enums\TaskStatus;
use App\Http\Requests\Concerns\HasTaskMessages;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UpdateTaskStatusRequest extends FormRequest
{
    use HasTaskMessages;

    /**
     * Les droits sont vérifiés avant la validation : un membre qui ne voit pas
     * la tâche reçoit 404 même si les données envoyées sont invalides.
     */
    public function authorize(): Response
    {
        return Gate::inspect('changeStatus', $this->route('task'));
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(TaskStatus::class)],
        ];
    }
}

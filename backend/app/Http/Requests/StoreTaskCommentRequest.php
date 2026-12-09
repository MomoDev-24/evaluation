<?php

namespace App\Http\Requests;

use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class StoreTaskCommentRequest extends FormRequest
{
    /**
     * Les droits sont vérifiés avant la validation : un membre qui ne voit pas
     * la tâche reçoit 404 même si les données envoyées sont invalides.
     */
    public function authorize(): Response
    {
        return Gate::inspect('comment', $this->route('task'));
    }

    public function rules(): array
    {
        return [
            'body' => ['required', 'string', 'max:5000'],
        ];
    }

    public function messages(): array
    {
        return [
            'body.required' => 'Le commentaire ne peut pas être vide.',
            'body.max' => 'Le commentaire ne peut pas dépasser 5000 caractères.',
        ];
    }
}

<?php

namespace App\Http\Requests\Concerns;

/**
 * Messages d'erreur en français partagés par les requêtes de tâches.
 */
trait HasTaskMessages
{
    public function messages(): array
    {
        return [
            'title.required' => 'Le titre est obligatoire.',
            'title.max' => 'Le titre ne peut pas dépasser 255 caractères.',
            'due_date.date' => 'La date limite n\'est pas une date valide.',
            'due_date.after_or_equal' => 'La date limite ne peut pas être dans le passé.',
            'priority.enum' => 'La priorité doit être basse, normale ou haute.',
            'status.required' => 'Le statut est obligatoire.',
            'status.enum' => 'Le statut doit être « à faire », « en cours » ou « terminée ».',
            'category_id.required' => 'La catégorie est obligatoire.',
            'category_id.exists' => 'Cette catégorie n\'existe pas.',
            'assignee_id.exists' => 'Cet utilisateur n\'existe pas.',
        ];
    }
}

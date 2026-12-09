<?php

namespace App\Http\Resources;

use App\Models\Task;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Task
 */
class TaskResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        /** @var User $user */
        $user = $request->user();

        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'due_date' => $this->due_date?->toDateString(),
            'priority' => [
                'value' => $this->priority->value,
                'label' => $this->priority->label(),
            ],
            'status' => [
                'value' => $this->status->value,
                'label' => $this->status->label(),
            ],
            'category' => new CategoryResource($this->whenLoaded('category')),
            'creator' => $this->userSummary('creator'),
            'assignee' => $this->userSummary('assignee'),
            'comments_count' => $this->whenCounted('comments'),
            'comments' => TaskCommentResource::collection($this->whenLoaded('comments')),
            // Droits de l'utilisateur connecté : les clients s'en servent pour
            // afficher ou masquer les boutons. L'API reste seule juge.
            'can' => [
                'update' => $user->can('update', $this->resource),
                'delete' => $user->can('delete', $this->resource),
                'change_status' => $user->can('changeStatus', $this->resource),
                'comment' => $user->can('comment', $this->resource),
            ],
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }

    private function userSummary(string $relation): mixed
    {
        return $this->whenLoaded($relation, fn () => $this->{$relation}
            ? ['id' => $this->{$relation}->id, 'name' => $this->{$relation}->name]
            : null);
    }
}

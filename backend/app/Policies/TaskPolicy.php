<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Traduit le tableau des rôles du sujet.
 *
 * - Une tâche que l'utilisateur ne peut pas voir renvoie 404 (denyAsNotFound) :
 *   on ne révèle pas qu'elle existe.
 * - Une action interdite sur une tâche visible renvoie 403.
 */
class TaskPolicy
{
    public const NOT_FOUND_MESSAGE = 'Ressource introuvable.';

    /** L'administrateur a tous les droits sur toutes les tâches. */
    public function before(User $user, string $ability): ?bool
    {
        return $user->isAdmin() ? true : null;
    }

    public function create(User $user): bool
    {
        return true;
    }

    /** Membre : tâches qu'il a créées ou qui lui sont assignées. */
    public function view(User $user, Task $task): Response
    {
        return $task->isCreatedBy($user) || $task->isAssignedTo($user)
            ? Response::allow()
            : Response::denyAsNotFound(self::NOT_FOUND_MESSAGE);
    }

    /** Membre : tâches qu'il a créées. */
    public function update(User $user, Task $task): Response
    {
        return $this->creatorOnly($user, $task, 'Seul le créateur de la tâche peut la modifier.');
    }

    /** Membre : tâches qu'il a créées. */
    public function delete(User $user, Task $task): Response
    {
        return $this->creatorOnly($user, $task, 'Seul le créateur de la tâche peut la supprimer.');
    }

    /** Membre : tâches qu'il a créées ou qui lui sont assignées. */
    public function changeStatus(User $user, Task $task): Response
    {
        return $this->view($user, $task);
    }

    /** Membre : tâches qu'il peut voir. */
    public function comment(User $user, Task $task): Response
    {
        return $this->view($user, $task);
    }

    private function creatorOnly(User $user, Task $task, string $message): Response
    {
        $visibility = $this->view($user, $task);

        if ($visibility->denied()) {
            return $visibility;
        }

        return $task->isCreatedBy($user) ? Response::allow() : Response::deny($message);
    }
}

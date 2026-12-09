<?php

namespace Database\Seeders;

use App\Models\Task;
use Illuminate\Database\Seeder;

/**
 * Ajoute quelques commentaires sur une tâche sur deux, écrits par
 * le créateur et l'assigné (les seuls membres qui la voient).
 */
class TaskCommentSeeder extends Seeder
{
    public function run(): void
    {
        $bodies = [
            'Je m\'en occupe cette semaine.',
            'Peux-tu préciser le besoin ?',
            'C\'est fait, à vérifier de ton côté.',
            'Bloqué en attente d\'un retour client.',
        ];

        Task::orderBy('id')->get()->each(function (Task $task, int $index) use ($bodies) {
            if ($index % 2 === 1) {
                return;
            }

            $authors = array_values(array_unique(array_filter([$task->creator_id, $task->assignee_id])));

            foreach ($authors as $i => $authorId) {
                $task->comments()->create([
                    'user_id' => $authorId,
                    'body' => $bodies[($index + $i) % count($bodies)],
                ]);
            }
        });
    }
}

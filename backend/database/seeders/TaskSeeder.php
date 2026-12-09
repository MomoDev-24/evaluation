<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Une vingtaine de tâches fixes, réparties entre créateurs et assignés,
 * pour que chaque compte de démonstration ait un jeu de données prévisible.
 */
class TaskSeeder extends Seeder
{
    public function run(): void
    {
        $users = User::pluck('id', 'email');
        $categories = Category::pluck('id', 'name');

        // [titre, catégorie, créateur, assigné, statut, priorité, échéance (jours), description]
        $tasks = [
            ['Mettre en place l\'API d\'authentification', 'Développement', 'admin', 'awa', 'done', 'high', -5, 'Connexion par jeton Sanctum.'],
            ['Concevoir la maquette du tableau de bord', 'Design', 'admin', 'ines', 'in_progress', 'high', 3, 'Version ordinateur et tablette.'],
            ['Rédiger la newsletter de décembre', 'Marketing', 'admin', 'koffi', 'todo', 'normal', 10, null],
            ['Répondre aux tickets en attente', 'Support', 'admin', null, 'todo', 'high', 1, 'Prioriser les clients premium.'],
            ['Corriger le bug d\'export CSV', 'Développement', 'awa', 'awa', 'in_progress', 'high', 2, 'Les accents sont mal encodés.'],
            ['Écrire les tests de la liste des tâches', 'Développement', 'awa', 'koffi', 'todo', 'normal', 7, null],
            ['Mettre à jour la documentation de l\'API', 'Développement', 'awa', null, 'todo', 'low', null, null],
            ['Préparer la démo client', 'Design', 'awa', 'ines', 'todo', 'high', 5, 'Slides et environnement de test.'],
            ['Optimiser les requêtes de la page d\'accueil', 'Développement', 'awa', 'admin', 'done', 'normal', null, null],
            ['Créer les visuels pour les réseaux sociaux', 'Marketing', 'koffi', 'ines', 'in_progress', 'normal', 4, null],
            ['Analyser les statistiques du site', 'Marketing', 'koffi', 'koffi', 'todo', 'low', 14, 'Rapport mensuel.'],
            ['Organiser le webinaire produit', 'Marketing', 'koffi', 'awa', 'todo', 'high', 20, null],
            ['Mettre à jour la FAQ', 'Support', 'koffi', null, 'done', 'low', null, null],
            ['Former l\'équipe support au nouvel outil', 'Support', 'koffi', 'koffi', 'in_progress', 'normal', 6, null],
            ['Refondre la page de connexion', 'Design', 'ines', 'ines', 'todo', 'normal', 8, 'Accessibilité et mode sombre.'],
            ['Choisir la palette de couleurs', 'Design', 'ines', 'awa', 'done', 'low', null, null],
            ['Tester l\'application sur tablette', 'Support', 'ines', 'koffi', 'todo', 'normal', 9, null],
            ['Rédiger le guide utilisateur', 'Support', 'ines', null, 'todo', 'normal', 15, null],
            ['Configurer l\'intégration continue', 'Développement', 'admin', 'awa', 'todo', 'normal', 12, 'Lancer les tests à chaque push.'],
            ['Planifier la réunion de lancement', 'Marketing', 'admin', 'admin', 'in_progress', 'low', 2, null],
        ];

        foreach ($tasks as [$title, $category, $creator, $assignee, $status, $priority, $dueIn, $description]) {
            $task = new Task([
                'title' => $title,
                'description' => $description,
                'category_id' => $categories[$category],
                'assignee_id' => $assignee ? $users["{$assignee}@example.com"] : null,
                'status' => $status,
                'priority' => $priority,
                'due_date' => $dueIn === null ? null : now()->addDays($dueIn)->toDateString(),
            ]);
            $task->creator_id = $users["{$creator}@example.com"];
            $task->save();
        }
    }
}

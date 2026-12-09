<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tableau des droits du sujet, vérifié côté API.
 */
class TaskAccessTest extends TestCase
{
    use RefreshDatabase;

    private User $creator;

    private User $assignee;

    private User $outsider;

    private Task $task;

    protected function setUp(): void
    {
        parent::setUp();

        $this->creator = $this->member();
        $this->assignee = $this->member();
        $this->outsider = $this->member();

        $this->task = Task::factory()
            ->createdBy($this->creator)
            ->assignedTo($this->assignee)
            ->create();
    }

    // --- Membre étranger à la tâche : 404 partout (on ne révèle pas qu'elle existe) ---

    public function test_a_member_cannot_see_another_members_task(): void
    {
        $this->actingAsUser($this->outsider)
            ->getJson("/api/tasks/{$this->task->id}")
            ->assertNotFound()
            ->assertExactJson(['message' => 'Ressource introuvable.']);
    }

    public function test_a_hidden_task_and_a_missing_task_give_the_same_response(): void
    {
        $this->actingAsUser($this->outsider);

        $hidden = $this->getJson("/api/tasks/{$this->task->id}");
        $missing = $this->getJson('/api/tasks/999999');

        $hidden->assertNotFound();
        $missing->assertNotFound();
        $this->assertSame($missing->json(), $hidden->json());
    }

    public function test_a_member_cannot_update_another_members_task(): void
    {
        $this->actingAsUser($this->outsider)
            ->patchJson("/api/tasks/{$this->task->id}", ['title' => 'Piratée'])
            ->assertNotFound();

        $this->assertDatabaseMissing('tasks', ['title' => 'Piratée']);
    }

    public function test_a_member_gets_404_not_422_on_a_hidden_task_with_invalid_data(): void
    {
        $this->actingAsUser($this->outsider)
            ->patchJson("/api/tasks/{$this->task->id}", ['title' => ''])
            ->assertNotFound();
    }

    public function test_a_member_cannot_delete_another_members_task(): void
    {
        $this->actingAsUser($this->outsider)
            ->deleteJson("/api/tasks/{$this->task->id}")
            ->assertNotFound();

        $this->assertModelExists($this->task);
    }

    public function test_a_member_cannot_change_status_or_comment_another_members_task(): void
    {
        $this->actingAsUser($this->outsider);

        $this->patchJson("/api/tasks/{$this->task->id}/status", ['status' => 'done'])->assertNotFound();
        $this->getJson("/api/tasks/{$this->task->id}/comments")->assertNotFound();
        $this->postJson("/api/tasks/{$this->task->id}/comments", ['body' => 'Coucou'])->assertNotFound();

        $this->assertSame('todo', $this->task->fresh()->status->value);
        $this->assertDatabaseCount('task_comments', 0);
    }

    // --- Assigné : voit, change le statut, commente ; ne modifie ni ne supprime (403) ---

    public function test_the_assignee_can_see_the_task(): void
    {
        $this->actingAsUser($this->assignee)
            ->getJson("/api/tasks/{$this->task->id}")
            ->assertOk()
            ->assertJsonPath('data.can', [
                'update' => false,
                'delete' => false,
                'change_status' => true,
                'comment' => true,
            ]);
    }

    public function test_the_assignee_gets_403_when_updating(): void
    {
        $this->actingAsUser($this->assignee)
            ->patchJson("/api/tasks/{$this->task->id}", ['title' => 'Nouveau titre'])
            ->assertForbidden()
            ->assertJsonPath('message', 'Seul le créateur de la tâche peut la modifier.');
    }

    public function test_the_assignee_gets_403_when_deleting(): void
    {
        $this->actingAsUser($this->assignee)
            ->deleteJson("/api/tasks/{$this->task->id}")
            ->assertForbidden();

        $this->assertModelExists($this->task);
    }

    public function test_the_assignee_can_change_the_status(): void
    {
        $this->actingAsUser($this->assignee)
            ->patchJson("/api/tasks/{$this->task->id}/status", ['status' => 'in_progress'])
            ->assertOk()
            ->assertJsonPath('data.status.value', 'in_progress');
    }

    public function test_the_assignee_can_comment(): void
    {
        $this->actingAsUser($this->assignee)
            ->postJson("/api/tasks/{$this->task->id}/comments", ['body' => 'Je m\'en occupe'])
            ->assertCreated();
    }

    // --- Créateur : tous les droits sur ses tâches ---

    public function test_the_creator_can_update_change_status_and_delete(): void
    {
        $this->actingAsUser($this->creator);

        $this->patchJson("/api/tasks/{$this->task->id}", ['title' => 'Titre corrigé'])
            ->assertOk()
            ->assertJsonPath('data.title', 'Titre corrigé');

        $this->patchJson("/api/tasks/{$this->task->id}/status", ['status' => 'done'])->assertOk();

        $this->deleteJson("/api/tasks/{$this->task->id}")->assertNoContent();
        $this->assertModelMissing($this->task);
    }

    // --- Admin : toutes les tâches ---

    public function test_an_admin_can_do_everything_on_any_task(): void
    {
        $this->actingAsUser($this->admin());

        $this->getJson("/api/tasks/{$this->task->id}")
            ->assertOk()
            ->assertJsonPath('data.can.update', true);
        $this->patchJson("/api/tasks/{$this->task->id}", ['priority' => 'high'])->assertOk();
        $this->patchJson("/api/tasks/{$this->task->id}/status", ['status' => 'done'])->assertOk();
        $this->postJson("/api/tasks/{$this->task->id}/comments", ['body' => 'Vu'])->assertCreated();
        $this->deleteJson("/api/tasks/{$this->task->id}")->assertNoContent();
    }
}

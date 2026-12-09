<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Task;
use App\Models\TaskComment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_member_creates_a_task_and_assigns_it_to_anyone(): void
    {
        $member = $this->member();
        $other = $this->member();
        $category = Category::factory()->create();

        $this->actingAsUser($member)
            ->postJson('/api/tasks', [
                'title' => 'Préparer la démo',
                'description' => 'Slides',
                'due_date' => now()->addDays(3)->toDateString(),
                'priority' => 'high',
                'category_id' => $category->id,
                'assignee_id' => $other->id,
            ])
            ->assertCreated()
            ->assertJsonPath('data.title', 'Préparer la démo')
            ->assertJsonPath('data.priority', ['value' => 'high', 'label' => 'Haute'])
            ->assertJsonPath('data.creator.id', $member->id)
            ->assertJsonPath('data.assignee.id', $other->id)
            ->assertJsonPath('data.category.id', $category->id);
    }

    public function test_defaults_are_todo_and_normal(): void
    {
        $this->actingAsUser($this->member())
            ->postJson('/api/tasks', ['title' => 'Minimal', 'category_id' => Category::factory()->create()->id])
            ->assertCreated()
            ->assertJsonPath('data.status.value', 'todo')
            ->assertJsonPath('data.status.label', 'À faire')
            ->assertJsonPath('data.priority.value', 'normal')
            ->assertJsonPath('data.assignee', null)
            ->assertJsonPath('data.due_date', null);
    }

    public function test_the_creator_is_always_the_connected_user(): void
    {
        $member = $this->member();
        $someoneElse = $this->member();

        $this->actingAsUser($member)
            ->postJson('/api/tasks', [
                'title' => 'Tentative',
                'category_id' => Category::factory()->create()->id,
                'creator_id' => $someoneElse->id,
            ])
            ->assertCreated()
            ->assertJsonPath('data.creator.id', $member->id);
    }

    public function test_creation_validation_rules(): void
    {
        $this->actingAsUser($this->member())
            ->postJson('/api/tasks', [
                'title' => str_repeat('a', 256),
                'due_date' => now()->subDay()->toDateString(),
                'priority' => 'urgent',
                'status' => 'archived',
                'category_id' => 999,
                'assignee_id' => 999,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'due_date', 'priority', 'status', 'category_id', 'assignee_id'])
            ->assertJsonPath('errors.due_date.0', 'La date limite ne peut pas être dans le passé.');
    }

    public function test_title_and_category_are_required(): void
    {
        $this->actingAsUser($this->member())
            ->postJson('/api/tasks', [])
            ->assertUnprocessable()
            ->assertJsonPath('errors.title.0', 'Le titre est obligatoire.')
            ->assertJsonPath('errors.category_id.0', 'La catégorie est obligatoire.');
    }

    public function test_title_of_255_characters_and_due_date_today_are_accepted(): void
    {
        $this->actingAsUser($this->member())
            ->postJson('/api/tasks', [
                'title' => str_repeat('a', 255),
                'due_date' => now()->toDateString(),
                'category_id' => Category::factory()->create()->id,
            ])
            ->assertCreated();
    }

    public function test_an_overdue_task_can_still_be_updated_without_changing_its_date(): void
    {
        $member = $this->member();
        $task = Task::factory()->createdBy($member)->create(['due_date' => now()->subWeek()->toDateString()]);

        $this->actingAsUser($member);

        $this->putJson("/api/tasks/{$task->id}", [
            'title' => 'Toujours en retard',
            'due_date' => $task->due_date->toDateString(),
            'category_id' => $task->category_id,
        ])->assertOk();

        $this->patchJson("/api/tasks/{$task->id}", ['due_date' => now()->subDay()->toDateString()])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('due_date');
    }

    public function test_update_validation_rules(): void
    {
        $member = $this->member();
        $task = Task::factory()->createdBy($member)->create();

        $this->actingAsUser($member)
            ->patchJson("/api/tasks/{$task->id}", ['title' => '', 'category_id' => null, 'status' => 'x'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'category_id', 'status']);
    }

    public function test_status_endpoint_requires_a_valid_status(): void
    {
        $member = $this->member();
        $task = Task::factory()->createdBy($member)->create();

        $this->actingAsUser($member);
        $this->patchJson("/api/tasks/{$task->id}/status", [])->assertJsonValidationErrors('status');
        $this->patchJson("/api/tasks/{$task->id}/status", ['status' => 'finie'])->assertJsonValidationErrors('status');
    }

    public function test_show_includes_comments_oldest_first(): void
    {
        $member = $this->member();
        $task = Task::factory()->createdBy($member)->create();
        TaskComment::factory()->for($task)->create(['user_id' => $member->id, 'body' => 'Premier', 'created_at' => now()->subHour()]);
        TaskComment::factory()->for($task)->create(['user_id' => $member->id, 'body' => 'Second']);

        $this->actingAsUser($member)
            ->getJson("/api/tasks/{$task->id}")
            ->assertOk()
            ->assertJsonPath('data.comments_count', 2)
            ->assertJsonPath('data.comments.0.body', 'Premier')
            ->assertJsonPath('data.comments.0.author.id', $member->id)
            ->assertJsonPath('data.comments.1.body', 'Second');
    }

    public function test_deleting_a_task_deletes_its_comments(): void
    {
        $member = $this->member();
        $task = Task::factory()->createdBy($member)->create();
        TaskComment::factory()->count(2)->for($task)->create(['user_id' => $member->id]);

        $this->actingAsUser($member)->deleteJson("/api/tasks/{$task->id}")->assertNoContent();

        $this->assertDatabaseCount('task_comments', 0);
    }

    public function test_unknown_task_returns_404_json(): void
    {
        $this->actingAsUser($this->admin())
            ->getJson('/api/tasks/424242')
            ->assertNotFound()
            ->assertExactJson(['message' => 'Ressource introuvable.']);
    }
}

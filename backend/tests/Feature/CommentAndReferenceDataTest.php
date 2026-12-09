<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommentAndReferenceDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_comments_are_listed_with_author_and_date(): void
    {
        $member = $this->member();
        $task = Task::factory()->createdBy($member)->create();

        $this->actingAsUser($member)
            ->postJson("/api/tasks/{$task->id}/comments", ['body' => 'Premier commentaire'])
            ->assertCreated()
            ->assertJsonPath('data.body', 'Premier commentaire')
            ->assertJsonPath('data.author.id', $member->id);

        $this->getJson("/api/tasks/{$task->id}/comments")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonStructure(['data' => [['id', 'body', 'author' => ['id', 'name'], 'created_at']]]);
    }

    public function test_a_comment_cannot_be_empty(): void
    {
        $member = $this->member();
        $task = Task::factory()->createdBy($member)->create();

        $this->actingAsUser($member)
            ->postJson("/api/tasks/{$task->id}/comments", ['body' => ''])
            ->assertUnprocessable()
            ->assertJsonPath('errors.body.0', 'Le commentaire ne peut pas être vide.');
    }

    public function test_users_list_exposes_only_id_name_and_email(): void
    {
        $member = $this->member();

        $this->actingAsUser($member)
            ->getJson('/api/users')
            ->assertOk()
            ->assertExactJson(['data' => [['id' => $member->id, 'name' => $member->name, 'email' => $member->email]]]);
    }

    public function test_categories_are_listed(): void
    {
        Category::factory()->count(4)->create();

        $this->actingAsUser($this->member())
            ->getJson('/api/categories')
            ->assertOk()
            ->assertJsonCount(4, 'data')
            ->assertJsonStructure(['data' => [['id', 'name', 'color']]]);
    }

    public function test_unknown_api_route_returns_json_404(): void
    {
        $this->actingAsUser($this->member())
            ->getJson('/api/nope')
            ->assertNotFound()
            ->assertExactJson(['message' => 'Ressource introuvable.']);
    }

    public function test_wrong_http_method_returns_json_405(): void
    {
        $this->actingAsUser($this->member())
            ->postJson('/api/categories')
            ->assertMethodNotAllowed()
            ->assertJsonMissingPath('trace');
    }
}

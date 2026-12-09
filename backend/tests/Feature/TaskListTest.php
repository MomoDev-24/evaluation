<?php

namespace Tests\Feature;

use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskListTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_member_only_lists_tasks_they_created_or_are_assigned_to(): void
    {
        $member = $this->member();
        $other = $this->member();

        $created = Task::factory()->createdBy($member)->create();
        $assigned = Task::factory()->createdBy($other)->assignedTo($member)->create();
        Task::factory()->createdBy($other)->count(3)->create();

        $ids = $this->actingAsUser($member)
            ->getJson('/api/tasks')
            ->assertOk()
            ->json('data.*.id');

        $this->assertEqualsCanonicalizing([$created->id, $assigned->id], $ids);
    }

    public function test_an_admin_lists_all_tasks(): void
    {
        Task::factory()->count(4)->create();

        $this->actingAsUser($this->admin())
            ->getJson('/api/tasks')
            ->assertOk()
            ->assertJsonPath('meta.total', 4);
    }

    public function test_the_list_is_paginated_by_15(): void
    {
        Task::factory()->count(20)->create();

        $this->actingAsUser($this->admin());

        $this->getJson('/api/tasks')
            ->assertOk()
            ->assertJsonCount(15, 'data')
            ->assertJsonPath('meta.per_page', 15)
            ->assertJsonPath('meta.total', 20)
            ->assertJsonPath('meta.last_page', 2);

        $this->getJson('/api/tasks?page=2')->assertJsonCount(5, 'data');
    }

    public function test_filters_by_status_and_priority(): void
    {
        Task::factory()->create(['status' => 'done', 'priority' => 'high']);
        Task::factory()->create(['status' => 'done', 'priority' => 'low']);
        Task::factory()->create(['status' => 'todo', 'priority' => 'high']);

        $this->actingAsUser($this->admin());

        $this->getJson('/api/tasks?status=done')->assertJsonPath('meta.total', 2);
        $this->getJson('/api/tasks?priority=high')->assertJsonPath('meta.total', 2);
        $this->getJson('/api/tasks?status=done&priority=high')->assertJsonPath('meta.total', 1);
    }

    public function test_search_looks_in_the_title(): void
    {
        Task::factory()->create(['title' => 'Facture client Dupont']);
        Task::factory()->create(['title' => 'Réunion', 'description' => 'parler de la facture']);

        $this->actingAsUser($this->admin())
            ->getJson('/api/tasks?search=facture')
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.title', 'Facture client Dupont');
    }

    public function test_filters_stay_inside_what_the_member_can_see(): void
    {
        $member = $this->member();
        Task::factory()->create(['status' => 'done']);
        Task::factory()->createdBy($member)->create(['status' => 'done']);

        $this->actingAsUser($member)
            ->getJson('/api/tasks?status=done')
            ->assertJsonPath('meta.total', 1);
    }

    public function test_assignee_filter_accepts_me(): void
    {
        $member = $this->member();
        Task::factory()->createdBy($member)->assignedTo($member)->create();
        Task::factory()->createdBy($member)->create();

        $this->actingAsUser($member)
            ->getJson('/api/tasks?assignee_id=me')
            ->assertJsonPath('meta.total', 1);
    }

    public function test_sort_by_priority(): void
    {
        Task::factory()->create(['priority' => 'normal']);
        Task::factory()->create(['priority' => 'high']);
        Task::factory()->create(['priority' => 'low']);

        $this->actingAsUser($this->admin())
            ->getJson('/api/tasks?sort=-priority')
            ->assertJsonPath('data.*.priority.value', ['high', 'normal', 'low']);
    }

    public function test_invalid_filters_return_422(): void
    {
        $this->actingAsUser($this->admin())
            ->getJson('/api/tasks?status=archived&priority=urgent&sort=password')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status', 'priority', 'sort']);
    }
}

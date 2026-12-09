<?php

namespace Database\Factories;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Category;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Task>
 */
class TaskFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => rtrim(fake()->sentence(4), '.'),
            'description' => fake()->optional()->paragraph(),
            'due_date' => fake()->optional()->dateTimeBetween('now', '+1 month')?->format('Y-m-d'),
            'priority' => fake()->randomElement(TaskPriority::cases()),
            'status' => TaskStatus::Todo,
            'category_id' => Category::factory(),
            'creator_id' => User::factory(),
            'assignee_id' => null,
        ];
    }

    public function createdBy(User $user): static
    {
        return $this->state(fn () => ['creator_id' => $user->id]);
    }

    public function assignedTo(?User $user): static
    {
        return $this->state(fn () => ['assignee_id' => $user?->id]);
    }
}

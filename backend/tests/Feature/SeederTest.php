<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_seeders_create_the_expected_data(): void
    {
        $this->assertSame(1, User::where('role', UserRole::Admin)->count());
        $this->assertSame(3, User::where('role', UserRole::Member)->count());
        $this->assertSame(4, Category::count());
        $this->assertGreaterThanOrEqual(20, Task::count());
    }

    public function test_the_readme_accounts_can_log_in(): void
    {
        foreach (['admin', 'awa', 'koffi', 'ines'] as $name) {
            $this->postJson('/api/login', ['email' => "{$name}@example.com", 'password' => 'password'])
                ->assertOk();
        }
    }
}

<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TaskTest extends TestCase
{
    use RefreshDatabase;

    private function validTask(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Finish Laravel API',
            'description' => 'Complete validation and API tests.',
            'status' => 'todo',
            'priority' => 'high',
            'due_date' => '2026-08-20',
        ], $overrides);
    }

    public function test_unauthenticated_user_cannot_access_tasks(): void
    {
        $this->getJson('/api/tasks')->assertUnauthorized();
        $this->postJson('/api/tasks', $this->validTask())->assertUnauthorized();
    }

    public function test_user_can_create_task_without_setting_user_id(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $this->postJson('/api/tasks', $this->validTask(['user_id' => 999]))
            ->assertCreated()->assertJsonPath('data.title', 'Finish Laravel API')->assertJsonMissingPath('data.user_id');
        $this->assertDatabaseHas('tasks', ['user_id' => $user->id, 'title' => 'Finish Laravel API']);
    }

    public function test_task_validation_rejects_invalid_values(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $this->postJson('/api/tasks', ['title' => '', 'status' => 'invalid', 'priority' => 'urgent'])
            ->assertUnprocessable()->assertJsonValidationErrors(['title', 'status', 'priority']);
    }

    public function test_user_lists_only_own_tasks_with_pagination(): void
    {
        $user = User::factory()->create();
        Task::factory(11)->for($user)->create();
        Task::factory(2)->for(User::factory())->create();
        Sanctum::actingAs($user);
        $this->getJson('/api/tasks')->assertOk()->assertJsonCount(10, 'data')
            ->assertJsonPath('meta.total', 11)->assertJsonStructure(['data', 'links', 'meta']);
    }

    public function test_status_filter_works(): void
    {
        $user = User::factory()->create();
        Task::factory()->for($user)->create(['status' => 'todo']);
        Task::factory()->for($user)->create(['status' => 'done']);
        Sanctum::actingAs($user);
        $this->getJson('/api/tasks?status=todo')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.status', 'todo');
    }

    public function test_priority_filter_works(): void
    {
        $user = User::factory()->create();
        Task::factory()->for($user)->create(['priority' => 'high']);
        Task::factory()->for($user)->create(['priority' => 'low']);
        Sanctum::actingAs($user);
        $this->getJson('/api/tasks?priority=high')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.priority', 'high');
    }

    public function test_title_search_and_combined_filters_work(): void
    {
        $user = User::factory()->create();
        Task::factory()->for($user)->create(['title' => 'Laravel portfolio', 'status' => 'todo', 'priority' => 'high']);
        Task::factory()->for($user)->create(['title' => 'Laravel done', 'status' => 'done', 'priority' => 'high']);
        Sanctum::actingAs($user);
        $this->getJson('/api/tasks?status=todo&priority=high&search=Laravel')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Laravel portfolio');
    }

    public function test_invalid_filter_is_rejected(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/api/tasks?status=invalid')->assertUnprocessable()->assertJsonValidationErrors('status');
    }

    public function test_user_can_show_own_task(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->for($user)->create();
        Sanctum::actingAs($user);
        $this->getJson("/api/tasks/{$task->id}")->assertOk()->assertJsonPath('data.id', $task->id);
    }

    public function test_user_cannot_view_another_users_task(): void
    {
        $task = Task::factory()->for(User::factory())->create();
        Sanctum::actingAs(User::factory()->create());
        $this->getJson("/api/tasks/{$task->id}")->assertForbidden();
    }

    public function test_user_can_update_own_task_with_patch(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->for($user)->create(['status' => 'todo']);
        Sanctum::actingAs($user);
        $this->patchJson("/api/tasks/{$task->id}", ['status' => 'done'])
            ->assertOk()->assertJsonPath('data.status', 'done');
    }

    public function test_user_cannot_update_another_users_task(): void
    {
        $task = Task::factory()->for(User::factory())->create();
        Sanctum::actingAs(User::factory()->create());
        $this->putJson("/api/tasks/{$task->id}", ['title' => 'Forbidden'])->assertForbidden();
    }

    public function test_user_can_delete_own_task(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->for($user)->create();
        Sanctum::actingAs($user);
        $this->deleteJson("/api/tasks/{$task->id}")->assertOk()->assertJson(['message' => 'Task deleted successfully.']);
        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
    }

    public function test_user_cannot_delete_another_users_task(): void
    {
        $task = Task::factory()->for(User::factory())->create();
        Sanctum::actingAs(User::factory()->create());
        $this->deleteJson("/api/tasks/{$task->id}")->assertForbidden();
        $this->assertDatabaseHas('tasks', ['id' => $task->id]);
    }
}

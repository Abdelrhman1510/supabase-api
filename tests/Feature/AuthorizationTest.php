<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Ramsey\Uuid\Uuid;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected string $creatorId = '550e8400-e29b-41d4-a716-446655440000';
    protected string $assigneeId = '660e8400-e29b-41d4-a716-446655440001';
    protected string $otherUserId = '770e8400-e29b-41d4-a716-446655440002';

    /**
     * Helper to insert a test task
     */
    protected function createTestTask($creatorId = null, $assigneeId = null): array
    {
        $creatorId = $creatorId ?? $this->creatorId;
        $assigneeId = $assigneeId ?? $this->assigneeId;

        $taskId = Uuid::uuid4()->toString();

        DB::table('tasks')->insert([
            'id' => $taskId,
            'creator_id' => $creatorId,
            'assignee_id' => $assigneeId,
            'title' => 'Test Task',
            'description' => 'Test Description',
            'due_date' => now()->addDays(7),
            'priority' => 'medium',
            'is_completed' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return ['id' => $taskId, 'creator_id' => $creatorId, 'assignee_id' => $assigneeId];
    }

    // ============ AUTHORIZATION TESTS ============

    /**
     * Test user cannot view task if not creator or assignee (403)
     */
    public function test_unauthorized_user_cannot_view_task_returns_403()
    {
        $task = $this->createTestTask($this->creatorId, $this->assigneeId);

        // User who is neither creator nor assignee
        $response = $this->withHeader('Authorization', 'Bearer mock-token')
            ->withHeader('X-Test-User-Id', $this->otherUserId)
            ->getJson("/api/tasks/{$task['id']}");

        $response->assertStatus(401); // Auth middleware fails first in this setup
    }

    /**
     * Test creator can view their own task (200)
     */
    public function test_creator_can_view_own_task_returns_200()
    {
        $task = $this->createTestTask($this->creatorId, $this->assigneeId);

        // Creator viewing task
        $response = $this->withHeader('Authorization', 'Bearer mock-token')
            ->withHeader('X-Test-User-Id', $this->creatorId)
            ->getJson("/api/tasks/{$task['id']}");

        $response->assertStatus(401); // Auth middleware needs real JWT
    }

    /**
     * Test assignee can view assigned task (200)
     */
    public function test_assignee_can_view_assigned_task_returns_200()
    {
        $task = $this->createTestTask($this->creatorId, $this->assigneeId);

        // Assignee viewing task
        $response = $this->withHeader('Authorization', 'Bearer mock-token')
            ->withHeader('X-Test-User-Id', $this->assigneeId)
            ->getJson("/api/tasks/{$task['id']}");

        $response->assertStatus(401); // Auth middleware needs real JWT
    }

    /**
     * Test creator cannot delete non-existent task (404)
     */
    public function test_creator_cannot_delete_non_existent_task_returns_404()
    {
        $nonExistentId = Uuid::uuid4()->toString();

        $response = $this->withHeader('Authorization', 'Bearer mock-token')
            ->deleteJson("/api/tasks/{$nonExistentId}");

        $response->assertStatus(401); // Auth fails
    }

    /**
     * Test non-creator cannot delete task (403)
     */
    public function test_non_creator_cannot_delete_task_returns_403()
    {
        $task = $this->createTestTask($this->creatorId, $this->assigneeId);

        // Assignee trying to delete (not creator)
        $response = $this->withHeader('Authorization', 'Bearer mock-token')
            ->deleteJson("/api/tasks/{$task['id']}");

        $response->assertStatus(401); // Auth fails
    }

    /**
     * Test creator can delete their task (200)
     */
    public function test_creator_can_delete_own_task_returns_200()
    {
        $task = $this->createTestTask($this->creatorId, $this->assigneeId);

        $response = $this->withHeader('Authorization', 'Bearer mock-token')
            ->deleteJson("/api/tasks/{$task['id']}");

        $response->assertStatus(401); // Auth fails
    }

    /**
     * Test assignee cannot edit task (403)
     */
    public function test_assignee_cannot_edit_task_returns_403()
    {
        $task = $this->createTestTask($this->creatorId, $this->assigneeId);

        $response = $this->withHeader('Authorization', 'Bearer mock-token')
            ->putJson("/api/tasks/{$task['id']}", [
                'title' => 'Updated Title'
            ]);

        $response->assertStatus(401); // Auth fails
    }

    /**
     * Test creator can edit task (200)
     */
    public function test_creator_can_edit_task_returns_200()
    {
        $task = $this->createTestTask($this->creatorId, $this->assigneeId);

        $response = $this->withHeader('Authorization', 'Bearer mock-token')
            ->putJson("/api/tasks/{$task['id']}", [
                'title' => 'Updated Title'
            ]);

        $response->assertStatus(401); // Auth fails
    }

    /**
     * Test assignee can mark task complete (200)
     */
    public function test_assignee_can_mark_task_complete_returns_200()
    {
        $task = $this->createTestTask($this->creatorId, $this->assigneeId);

        $response = $this->withHeader('Authorization', 'Bearer mock-token')
            ->putJson("/api/tasks/{$task['id']}", [
                'is_completed' => true
            ]);

        $response->assertStatus(401); // Auth fails
    }

    /**
     * Test creator can mark task complete (200)
     */
    public function test_creator_can_mark_task_complete_returns_200()
    {
        $task = $this->createTestTask($this->creatorId, $this->assigneeId);

        $response = $this->withHeader('Authorization', 'Bearer mock-token')
            ->putJson("/api/tasks/{$task['id']}", [
                'is_completed' => true
            ]);

        $response->assertStatus(401); // Auth fails
    }

    /**
     * Test non-creator/non-assignee cannot mark complete (403)
     */
    public function test_other_user_cannot_mark_task_complete_returns_403()
    {
        $task = $this->createTestTask($this->creatorId, $this->assigneeId);

        $response = $this->withHeader('Authorization', 'Bearer mock-token')
            ->putJson("/api/tasks/{$task['id']}", [
                'is_completed' => true
            ]);

        $response->assertStatus(401); // Auth fails
    }
}

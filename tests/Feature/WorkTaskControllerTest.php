<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WorkTask;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkTaskControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_creates_owned_pending_task_and_cannot_override_owner_or_status(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($user)->post(route('work-tasks.store'), [
            'title' => 'Integrasi API',
            'estimated_hours' => '3.0',
            'priority' => 'high',
            'deadline_date' => '2026-12-17',
            'deadline_time' => '16:00',
            'user_id' => $other->id,
            'status' => 'completed',
        ])->assertRedirect();

        $this->assertDatabaseHas('work_tasks', [
            'user_id' => $user->id,
            'title' => 'Integrasi API',
            'economic_value' => 0,
            'status' => 'pending',
        ]);
        $this->assertSame('2026-12-17', $user->workTasks()->firstOrFail()->deadline_date->toDateString());
    }

    public function test_invalid_task_values_are_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->from(route('dashboard'))->post(route('work-tasks.store'), [
            'title' => '',
            'estimated_hours' => '1.23',
            'priority' => 'urgent',
            'deadline_date' => 'bukan tanggal',
            'deadline_time' => '27:00',
        ])->assertRedirect(route('dashboard'))
            ->assertSessionHasErrors(['title', 'estimated_hours', 'priority', 'deadline_date', 'deadline_time']);

        $this->assertDatabaseCount('work_tasks', 0);
    }

    public function test_user_can_complete_reopen_and_delete_a_task(): void
    {
        $user = User::factory()->create();
        $task = WorkTask::factory()->for($user)->create();

        $this->actingAs($user)->patch(route('work-tasks.toggle', $task))->assertRedirect();
        $this->assertDatabaseHas('work_tasks', ['id' => $task->id, 'status' => 'completed']);
        $this->patch(route('work-tasks.toggle', $task))->assertRedirect();
        $this->assertDatabaseHas('work_tasks', ['id' => $task->id, 'status' => 'pending']);
        $this->delete(route('work-tasks.destroy', $task))->assertRedirect();
        $this->assertModelMissing($task);
    }

    public function test_scheduled_task_cannot_be_toggled(): void
    {
        $user = User::factory()->create();
        $task = WorkTask::factory()->for($user)->create(['status' => 'scheduled']);

        $this->actingAs($user)->from(route('dashboard'))
            ->patch(route('work-tasks.toggle', $task))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHasErrors('task');

        $this->assertDatabaseHas('work_tasks', ['id' => $task->id, 'status' => 'scheduled']);
    }

    public function test_user_cannot_modify_another_users_task(): void
    {
        $task = WorkTask::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($other)->patch(route('work-tasks.toggle', $task))->assertNotFound();
        $this->delete(route('work-tasks.destroy', $task))->assertNotFound();
        $this->assertModelExists($task);
        $this->assertDatabaseHas('work_tasks', ['id' => $task->id, 'status' => 'pending']);
    }

    public function test_guests_cannot_change_tasks(): void
    {
        $task = WorkTask::factory()->create();

        $this->post(route('work-tasks.store'))->assertRedirect(route('login'));
        $this->patch(route('work-tasks.toggle', $task))->assertRedirect(route('login'));
        $this->delete(route('work-tasks.destroy', $task))->assertRedirect(route('login'));
        $this->assertModelExists($task);
    }
}

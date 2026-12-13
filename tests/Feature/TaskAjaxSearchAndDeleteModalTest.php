<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskAjaxSearchAndDeleteModalTest extends TestCase
{
    use RefreshDatabase;

    public function test_tasks_index_includes_searchbar_and_tasks_js(): void
    {
        $user = User::factory()->create(['is_admin' => false]);

        $response = $this->actingAs($user)->get(route('tasks.index'));

        $response->assertOk();
        $response->assertSee('id="search"', false);
        $response->assertSee('js/tasks.js', false);
    }

    public function test_ajax_search_returns_filtered_json_with_pagination(): void
    {
        $user = User::factory()->create(['is_admin' => false]);

        Task::create([
            'user_id' => $user->id,
            'title' => 'Alpha Report',
            'description' => 'Quarterly summary',
            'status' => 'pending',
        ]);

        Task::create([
            'user_id' => $user->id,
            'title' => 'Beta Cleanup',
            'description' => 'Database maintenance',
            'status' => 'completed',
        ]);

        $response = $this->actingAs($user)
            ->withHeaders([
                'X-Requested-With' => 'XMLHttpRequest',
                'Accept' => 'application/json',
            ])
            ->get(route('tasks.index', ['search' => 'Alpha']));

        $response->assertOk();
        $response->assertJsonCount(1, 'tasks');
        $response->assertJsonPath('tasks.0.title', 'Alpha Report');
        $response->assertJsonPath('pagination.total', 1);
    }

    public function test_delete_confirm_partial_and_ajax_delete_work_for_authorized_user(): void
    {
        $user = User::factory()->create(['is_admin' => false]);
        $otherUser = User::factory()->create(['is_admin' => false]);

        $ownTask = Task::create([
            'user_id' => $user->id,
            'title' => 'Deletable Task',
            'status' => 'pending',
        ]);

        $otherTask = Task::create([
            'user_id' => $otherUser->id,
            'title' => 'Protected Task',
            'status' => 'pending',
        ]);

        $this->actingAs($user)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('tasks.delete-confirm', $ownTask))
            ->assertOk()
            ->assertSee('Deletable Task')
            ->assertSee('Confirm Delete');

        $this->actingAs($user)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('tasks.delete-confirm', $otherTask))
            ->assertForbidden();

        $this->actingAs($user)
            ->withHeaders([
                'X-Requested-With' => 'XMLHttpRequest',
                'Accept' => 'application/json',
            ])
            ->delete(route('tasks.destroy', $ownTask))
            ->assertOk()
            ->assertJson(['message' => 'Task deleted successfully.']);

        $this->assertDatabaseMissing('tasks', ['id' => $ownTask->id]);
    }
}

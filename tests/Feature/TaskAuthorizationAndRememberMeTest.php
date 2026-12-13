<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class TaskAuthorizationAndRememberMeTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_all_tasks(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $userA = User::factory()->create(['is_admin' => false]);
        $userB = User::factory()->create(['is_admin' => false]);

        $taskA = Task::create([
            'user_id' => $userA->id,
            'title' => 'User A Task',
            'status' => 'pending',
        ]);
        $taskB = Task::create([
            'user_id' => $userB->id,
            'title' => 'User B Task',
            'status' => 'completed',
        ]);

        $response = $this->actingAs($admin)->get(route('tasks.index'));

        $response->assertOk();
        $response->assertSee('User A Task');
        $response->assertSee('User B Task');

        $this->actingAs($admin)->get(route('tasks.show', $taskA))->assertOk();
        $this->actingAs($admin)->get(route('tasks.show', $taskB))->assertOk();
    }

    public function test_admin_can_manage_any_users_task(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $owner = User::factory()->create(['is_admin' => false]);

        $task = Task::create([
            'user_id' => $owner->id,
            'title' => 'Original Title',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->get(route('tasks.edit', $task))
            ->assertOk();

        $this->actingAs($admin)
            ->put(route('tasks.update', $task), [
                'title' => 'Updated By Admin',
                'description' => 'Admin updated description',
                'status' => 'in_progress',
            ])
            ->assertRedirect(route('tasks.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'title' => 'Updated By Admin',
            'status' => 'in_progress',
        ]);

        $this->actingAs($admin)
            ->delete(route('tasks.destroy', $task))
            ->assertRedirect(route('tasks.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
    }

    public function test_regular_user_only_sees_own_tasks_and_is_redirected_with_error_for_others_tasks(): void
    {
        $user = User::factory()->create(['is_admin' => false]);
        $otherUser = User::factory()->create(['is_admin' => false]);

        $ownTask = Task::create([
            'user_id' => $user->id,
            'title' => 'My Own Task',
            'status' => 'pending',
        ]);
        $otherTask = Task::create([
            'user_id' => $otherUser->id,
            'title' => 'Someone Elses Task',
            'status' => 'pending',
        ]);

        $indexResponse = $this->actingAs($user)->get(route('tasks.index'));
        $indexResponse->assertOk();
        $indexResponse->assertSee('My Own Task');
        $indexResponse->assertDontSee('Someone Elses Task');

        $this->actingAs($user)->get(route('tasks.show', $ownTask))->assertOk();

        $this->actingAs($user)
            ->get(route('tasks.show', $otherTask))
            ->assertRedirect(route('tasks.index'))
            ->assertSessionHas('error', 'You are not authorized to view this task.');

        $this->actingAs($user)
            ->get(route('tasks.edit', $otherTask))
            ->assertRedirect(route('tasks.index'))
            ->assertSessionHas('error', 'You are not authorized to edit this task.');

        $this->actingAs($user)
            ->put(route('tasks.update', $otherTask), [
                'title' => 'Hacked',
                'status' => 'completed',
            ])
            ->assertRedirect(route('tasks.index'))
            ->assertSessionHas('error', 'You are not authorized to update this task.');

        $this->actingAs($user)
            ->delete(route('tasks.destroy', $otherTask))
            ->assertRedirect(route('tasks.index'))
            ->assertSessionHas('error', 'You are not authorized to delete this task.');

        $this->assertDatabaseHas('tasks', [
            'id' => $otherTask->id,
            'title' => 'Someone Elses Task',
        ]);
    }

    public function test_login_with_remember_me_sets_remember_cookie_and_token(): void
    {
        $user = User::factory()->create([
            'email' => 'remember@example.com',
            'password' => 'secret123',
        ]);

        $response = $this->post(route('login.attempt'), [
            'email' => 'remember@example.com',
            'password' => 'secret123',
            'remember' => '1',
        ]);

        $response->assertRedirect(route('tasks.index'));
        $response->assertCookie(Auth::getRecallerName());
        $response->assertSessionHas('remember_me', true);
        $response->assertSessionHas('user_role', 'user');
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->getRememberToken());
    }

    public function test_login_without_remember_me_does_not_set_remember_cookie(): void
    {
        $user = User::factory()->create([
            'email' => 'norecord@example.com',
            'password' => 'secret123',
            'remember_token' => null,
        ]);

        $response = $this->post(route('login.attempt'), [
            'email' => 'norecord@example.com',
            'password' => 'secret123',
        ]);

        $response->assertRedirect(route('tasks.index'));
        $response->assertCookieMissing(Auth::getRecallerName());
        $response->assertSessionHas('remember_me', false);
        $response->assertSessionHas('user_role', 'user');
        $this->assertAuthenticatedAs($user);
        $this->assertEmpty($user->fresh()->getRememberToken());
    }
}

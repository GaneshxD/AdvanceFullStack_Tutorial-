<?php

namespace App\Providers;

use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('view-all-tasks', function (User $user): bool {
            return $user->isAdmin();
        });

        Gate::define('view-task', function (User $user, Task $task): bool {
            return $user->isAdmin() || $task->user_id === $user->id;
        });

        Gate::define('manage-task', function (User $user, Task $task): bool {
            return $user->isAdmin() || $task->user_id === $user->id;
        });
    }
}

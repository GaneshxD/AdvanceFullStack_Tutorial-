<x-layouts.app title="All Tasks">

    <x-page-header
        :title="auth()->user()->can('view-all-tasks') ? 'All Tasks' : 'My Tasks'"
        :description="auth()->user()->can('view-all-tasks') ? 'View and manage tasks across all users' : 'Manage and track your tasks'">
        <a href="{{ route('tasks.create') }}"
            class="btn btn-primary">
            + Create Task
        </a>
    </x-page-header>

    @if(session('success'))
    <x-alert type="success">
        {{ session('success') }}
    </x-alert>
    @endif

    @if(session('error'))
    <x-alert type="error">
        {{ session('error') }}
    </x-alert>
    @endif

    <div class="card">

        <div class="table-wrapper">

            <table>

                <thead>
                    <tr>
                        <th>Task</th>
                        @can('view-all-tasks')
                        <th>Owner</th>
                        @endcan
                        <th>Status</th>
                        <th>Due Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($tasks as $task)

                    <tr>
                        <td>
                            <strong>{{ $task->title }}</strong>
                        </td>

                        @can('view-all-tasks')
                        <td>
                            {{ $task->user?->name ?? 'Unassigned' }}
                        </td>
                        @endcan

                        <td>
                            <span class="badge badge-{{ $task->status }}">
                                {{ ucfirst(str_replace('_', ' ', $task->status)) }}
                            </span>
                        </td>

                        <td>
                            {{ $task->due_date?->format('M d, Y') ?? 'Not set' }}
                        </td>

                        <td>
                            <div class="actions">

                                <a href="{{ route('tasks.show', $task) }}"
                                    class="btn btn-outline">
                                    View
                                </a>

                                @can('manage-task', $task)
                                <a href="{{ route('tasks.edit', $task) }}"
                                    class="btn btn-secondary">
                                    Edit
                                </a>

                                <form action="{{ route('tasks.destroy', $task) }}"
                                    method="POST"
                                    onsubmit="return confirm('Delete this task?')">

                                    @csrf
                                    @method('DELETE')

                                    <button class="btn btn-danger">
                                        Delete
                                    </button>

                                </form>
                                @endcan

                            </div>
                        </td>
                    </tr>

                    @empty

                    <tr>
                        <td colspan="{{ auth()->user()->can('view-all-tasks') ? 5 : 4 }}">
                            <div class="empty-state">
                                <h3>No tasks found</h3>
                                <p>Create your first task to get started.</p>
                            </div>
                        </td>
                    </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </div>

</x-layouts.app>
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

    <div id="dynamic-alert-container"></div>

    <div class="card" id="tasks-container"
        data-index-url="{{ route('tasks.index') }}"
        data-is-admin="{{ auth()->user()->can('view-all-tasks') ? '1' : '0' }}">

        <x-searchbar id="search" placeholder="Search tasks..." />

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

                <tbody id="tasks-table-body">

                    @forelse($tasks as $task)

                    <tr data-task-row="{{ $task->id }}">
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

                                <button
                                    type="button"
                                    class="btn btn-danger btn-delete-task"
                                    data-task-id="{{ $task->id }}"
                                    data-delete-confirm-url="{{ route('tasks.delete-confirm', $task) }}">
                                    Delete
                                </button>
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

        <div id="tasks-pagination" class="pagination-bar">
            @if($tasks->lastPage() > 1)
                <div class="pagination-info">
                    Showing {{ $tasks->firstItem() ?? 0 }} to {{ $tasks->lastItem() ?? 0 }} of {{ $tasks->total() }} tasks
                </div>
                <div class="pagination-buttons">
                    <button
                        type="button"
                        class="btn btn-outline pagination-btn"
                        data-page="{{ max(1, $tasks->currentPage() - 1) }}"
                        {{ $tasks->onFirstPage() ? 'disabled' : '' }}>
                        Previous
                    </button>

                    @for($page = 1; $page <= $tasks->lastPage(); $page++)
                        <button
                            type="button"
                            class="btn {{ $page === $tasks->currentPage() ? 'btn-primary' : 'btn-outline' }} pagination-btn"
                            data-page="{{ $page }}">
                            {{ $page }}
                        </button>
                    @endfor

                    <button
                        type="button"
                        class="btn btn-outline pagination-btn"
                        data-page="{{ min($tasks->lastPage(), $tasks->currentPage() + 1) }}"
                        {{ $tasks->currentPage() === $tasks->lastPage() ? 'disabled' : '' }}>
                        Next
                    </button>
                </div>
            @endif
        </div>

    </div>

    <div id="delete-modal" class="modal-overlay" hidden aria-hidden="true">
        <div class="modal-dialog" role="dialog" aria-modal="true" aria-labelledby="delete-modal-title">
            <div id="delete-modal-body"></div>
        </div>
    </div>

    @push('scripts')
        <script src="{{ asset('js/tasks.js') }}"></script>
    @endpush

</x-layouts.app>

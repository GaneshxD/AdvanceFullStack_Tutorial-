<div class="modal-header">
    <h3>Confirm Delete</h3>
    <button type="button" class="modal-close" data-modal-close aria-label="Close">&times;</button>
</div>

<div class="modal-body">
    <p>Are you sure you want to delete the task <strong>{{ $task->title }}</strong>?</p>
    <p class="modal-subtext">This action cannot be undone.</p>
</div>

<div class="modal-footer">
    <button type="button" class="btn btn-secondary" data-modal-close>
        Cancel
    </button>
    <button
        type="button"
        class="btn btn-danger"
        data-confirm-delete
        data-task-id="{{ $task->id }}"
        data-delete-url="{{ route('tasks.destroy', $task) }}">
        Confirm Delete
    </button>
</div>

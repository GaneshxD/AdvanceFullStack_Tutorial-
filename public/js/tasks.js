console.log("tasks.js loaded");

document.addEventListener('DOMContentLoaded', () => {
    const tasksContainer = document.getElementById('tasks-container');
    const searchInput = document.getElementById('search');
    const tableBody = document.getElementById('tasks-table-body');
    const paginationContainer = document.getElementById('tasks-pagination');
    const alertContainer = document.getElementById('dynamic-alert-container');
    const deleteModal = document.getElementById('delete-modal');
    const deleteModalBody = document.getElementById('delete-modal-body');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    if (!tasksContainer || !tableBody) {
        return;
    }

    const indexUrl = tasksContainer.dataset.indexUrl;
    const isAdmin = tasksContainer.dataset.isAdmin === '1';

    const state = {
        search: searchInput ? searchInput.value.trim() : '',
        page: 1,
        isLoading: false,
        isDeleting: false,
        activeTaskId: null,
        abortController: null,
        debounceTimer: null,
    };

    function escapeHtml(value) {
        const div = document.createElement('div');
        div.textContent = value ?? '';
        return div.innerHTML;
    }

    function showAlert(type, message) {
        if (!alertContainer) {
            return;
        }
        alertContainer.innerHTML = `<div class="alert alert-${type === 'error' ? 'error' : 'success'}">${escapeHtml(message)}</div>`;
    }

    function openDeleteModal() {
        if (!deleteModal) {
            return;
        }
        deleteModal.hidden = false;
        deleteModal.setAttribute('aria-hidden', 'false');
    }

    function closeDeleteModal() {
        if (!deleteModal || !deleteModalBody) {
            return;
        }
        deleteModal.hidden = true;
        deleteModal.setAttribute('aria-hidden', 'true');
        deleteModalBody.innerHTML = '';
        state.activeTaskId = null;
        state.isDeleting = false;
    }

    async function fetchTasks() {
        if (state.abortController) {
            state.abortController.abort();
        }

        state.abortController = new AbortController();
        state.isLoading = true;

        const url = new URL(indexUrl, window.location.origin);
        if (state.search !== '') {
            url.searchParams.set('search', state.search);
        }
        if (state.page > 1) {
            url.searchParams.set('page', String(state.page));
        }

        try {
            const response = await fetch(url.toString(), {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
                signal: state.abortController.signal,
            });

            if (!response.ok) {
                throw new Error('Failed to load tasks.');
            }

            const data = await response.json();

            if (data.pagination && data.tasks.length === 0 && state.page > 1) {
                state.page = Math.max(1, data.pagination.last_page);
                await fetchTasks();
                return;
            }

            renderTasks(data);
            renderPagination(data.pagination);
        } catch (error) {
            if (error.name === 'AbortError') {
                return;
            }
            showAlert('error', 'Unable to load tasks. Please try again.');
        } finally {
            state.isLoading = false;
        }
    }

    function renderTasks(data) {
        const tasks = data.tasks || [];
        const showOwnerColumn = Boolean(data.is_admin ?? isAdmin);
        const colSpan = showOwnerColumn ? 5 : 4;

        if (tasks.length === 0) {
            tableBody.innerHTML = `
                <tr>
                    <td colspan="${colSpan}">
                        <div class="empty-state">
                            <h3>No tasks found</h3>
                            <p>${state.search ? 'Try adjusting your search query.' : 'Create your first task to get started.'}</p>
                        </div>
                    </td>
                </tr>
            `;
            return;
        }

        tableBody.innerHTML = tasks.map((task) => {
            const ownerCell = showOwnerColumn
                ? `<td>${escapeHtml(task.owner_name)}</td>`
                : '';

            const manageButtons = task.can_manage
                ? `
                    <a href="${escapeHtml(task.edit_url)}" class="btn btn-secondary">Edit</a>
                    <button
                        type="button"
                        class="btn btn-danger btn-delete-task"
                        data-task-id="${escapeHtml(String(task.id))}"
                        data-delete-confirm-url="${escapeHtml(task.delete_confirm_url)}">
                        Delete
                    </button>
                `
                : '';

            return `
                <tr data-task-row="${escapeHtml(String(task.id))}">
                    <td><strong>${escapeHtml(task.title)}</strong></td>
                    ${ownerCell}
                    <td>
                        <span class="badge badge-${escapeHtml(task.status)}">
                            ${escapeHtml(task.status_label)}
                        </span>
                    </td>
                    <td>${escapeHtml(task.due_date_formatted)}</td>
                    <td>
                        <div class="actions">
                            <a href="${escapeHtml(task.show_url)}" class="btn btn-outline">View</a>
                            ${manageButtons}
                        </div>
                    </td>
                </tr>
            `;
        }).join('');
    }

    function renderPagination(pagination) {
        if (!paginationContainer) {
            return;
        }

        if (!pagination || pagination.last_page <= 1) {
            paginationContainer.innerHTML = '';
            return;
        }

        const currentPage = pagination.current_page;
        const lastPage = pagination.last_page;

        let pageButtons = '';
        for (let page = 1; page <= lastPage; page += 1) {
            const activeClass = page === currentPage ? 'btn-primary' : 'btn-outline';
            pageButtons += `<button type="button" class="btn ${activeClass} pagination-btn" data-page="${page}">${page}</button>`;
        }

        paginationContainer.innerHTML = `
            <div class="pagination-info">
                Showing ${pagination.from ?? 0} to ${pagination.to ?? 0} of ${pagination.total} tasks
            </div>
            <div class="pagination-buttons">
                <button
                    type="button"
                    class="btn btn-outline pagination-btn"
                    data-page="${Math.max(1, currentPage - 1)}"
                    ${currentPage <= 1 ? 'disabled' : ''}>
                    Previous
                </button>
                ${pageButtons}
                <button
                    type="button"
                    class="btn btn-outline pagination-btn"
                    data-page="${Math.min(lastPage, currentPage + 1)}"
                    ${currentPage >= lastPage ? 'disabled' : ''}>
                    Next
                </button>
            </div>
        `;
    }

    if (searchInput) {
        searchInput.addEventListener('input', (event) => {
            const nextSearch = event.target.value.trim();

            clearTimeout(state.debounceTimer);
            state.debounceTimer = setTimeout(() => {
                state.search = nextSearch;
                state.page = 1;
                fetchTasks();
            }, 300);
        });
    }

    if (paginationContainer) {
        paginationContainer.addEventListener('click', (event) => {
            const button = event.target.closest('.pagination-btn');
            if (!button || button.disabled) {
                return;
            }

            const targetPage = Number(button.dataset.page);
            if (!Number.isInteger(targetPage) || targetPage < 1 || targetPage === state.page) {
                return;
            }

            state.page = targetPage;
            fetchTasks();
        });
    }

    tableBody.addEventListener('click', async (event) => {
        const deleteButton = event.target.closest('.btn-delete-task');
        if (!deleteButton) {
            return;
        }

        const confirmUrl = deleteButton.dataset.deleteConfirmUrl;
        state.activeTaskId = deleteButton.dataset.taskId;

        if (!confirmUrl || !deleteModalBody) {
            return;
        }

        deleteModalBody.innerHTML = '<div class="modal-body"><p>Loading confirmation...</p></div>';
        openDeleteModal();

        try {
            const response = await fetch(confirmUrl, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            if (!response.ok) {
                throw new Error('Failed to load delete confirmation.');
            }

            deleteModalBody.innerHTML = await response.text();
        } catch (error) {
            deleteModalBody.innerHTML = `
                <div class="modal-header">
                    <h3>Error</h3>
                    <button type="button" class="modal-close" data-modal-close aria-label="Close">&times;</button>
                </div>
                <div class="modal-body">
                    <p>Unable to load delete confirmation.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-modal-close>Close</button>
                </div>
            `;
        }
    });

    if (deleteModal) {
        deleteModal.addEventListener('click', async (event) => {
            if (event.target === deleteModal || event.target.closest('[data-modal-close]')) {
                closeDeleteModal();
                return;
            }

            const confirmButton = event.target.closest('[data-confirm-delete]');
            if (!confirmButton || state.isDeleting) {
                return;
            }

            const deleteUrl = confirmButton.dataset.deleteUrl;
            if (!deleteUrl) {
                return;
            }

            state.isDeleting = true;
            confirmButton.disabled = true;
            confirmButton.textContent = 'Deleting...';

            try {
                const response = await fetch(deleteUrl, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    },
                });

                const payload = await response.json().catch(() => ({}));

                if (!response.ok) {
                    throw new Error(payload.message || 'Failed to delete task.');
                }

                closeDeleteModal();
                showAlert('success', payload.message || 'Task deleted successfully.');
                await fetchTasks();
            } catch (error) {
                state.isDeleting = false;
                confirmButton.disabled = false;
                confirmButton.textContent = 'Confirm Delete';
                showAlert('error', error.message || 'Failed to delete task.');
            }
        });
    }
});

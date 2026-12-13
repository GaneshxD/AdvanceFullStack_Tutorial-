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
        scanCleanup: null,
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
        if (typeof state.scanCleanup === 'function') {
            state.scanCleanup();
            state.scanCleanup = null;
        }
        if (!deleteModal || !deleteModalBody) {
            return;
        }
        deleteModal.hidden = true;
        deleteModal.setAttribute('aria-hidden', 'true');
        deleteModalBody.innerHTML = '';
        state.activeTaskId = null;
        state.isDeleting = false;
    }

    function runHackerFaceScan() {
        return new Promise((resolve, reject) => {
            if (!deleteModalBody) {
                resolve();
                return;
            }

            deleteModalBody.innerHTML = `
                <div class="modal-header" style="background:#040b14;color:#4ade80;border-bottom-color:#14532d;">
                    <h3>BIOMETRIC PURGE PROTOCOL</h3>
                    <button type="button" class="modal-close" style="color:#4ade80;" data-modal-close aria-label="Close">&times;</button>
                </div>
                <div class="hacker-scan-container">
                    <div class="hacker-scan-stage">
                        <video id="hacker-scan-video" class="hacker-scan-video" autoplay muted playsinline></video>
                        <canvas id="hacker-scan-canvas" class="hacker-scan-canvas"></canvas>
                        <div class="hacker-scan-grid"></div>
                        <div class="hacker-scan-laser"></div>
                        <div class="hacker-scan-badge" id="hacker-scan-badge">FACE_ID // LOCKING...</div>
                    </div>
                    <div class="hacker-scan-progress-wrap">
                        <div class="hacker-scan-progress-bar" id="hacker-scan-progress"></div>
                    </div>
                    <div class="hacker-scan-log" id="hacker-scan-log"></div>
                    <div class="hacker-scan-status" id="hacker-scan-status">STATUS: INITIALIZING NEURAL SCANNER...</div>
                </div>
            `;

            const video = document.getElementById('hacker-scan-video');
            const canvas = document.getElementById('hacker-scan-canvas');
            const container = deleteModalBody.querySelector('.hacker-scan-container');
            const badge = document.getElementById('hacker-scan-badge');
            const progressBar = document.getElementById('hacker-scan-progress');
            const logEl = document.getElementById('hacker-scan-log');
            const statusEl = document.getElementById('hacker-scan-status');
            const ctx = canvas.getContext('2d');

            let mediaStream = null;
            let rafId = null;
            let cancelled = false;
            let isFailedState = false;
            const timers = [];

            const failCount = Math.random() < 0.5 ? 1 : 2;
            const totalAttempts = failCount + 1;
            const failDuration = 1250;
            const successDuration = 2000;
            const pauseAfterFail = 550;

            let attemptIndex = 0;
            let attemptStart = performance.now();

            const cleanup = () => {
                cancelled = true;
                timers.forEach((t) => clearTimeout(t));
                if (rafId) {
                    cancelAnimationFrame(rafId);
                }
                if (mediaStream) {
                    mediaStream.getTracks().forEach((track) => track.stop());
                    mediaStream = null;
                }
            };

            state.scanCleanup = () => {
                cleanup();
                reject(new Error('Scan cancelled'));
            };

            const appendLog = (text) => {
                if (!logEl || cancelled) return;
                const line = document.createElement('div');
                line.className = 'hacker-scan-log-line';
                line.textContent = `> ${text}`;
                logEl.appendChild(line);
                logEl.scrollTop = logEl.scrollHeight;
            };

            if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
                navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' }, audio: false })
                    .then((stream) => {
                        if (cancelled) {
                            stream.getTracks().forEach((track) => track.stop());
                            return;
                        }
                        mediaStream = stream;
                        video.srcObject = stream;
                        appendLog('OPTICAL SENSOR: LIVE CAMERA FEED LOCKED');
                    })
                    .catch(() => {
                        appendLog('OPTICAL SENSOR: SYNTHETIC WIREFRAME MODE');
                    });
            } else {
                appendLog('OPTICAL SENSOR: SYNTHETIC WIREFRAME MODE');
            }

            const drawHud = (now) => {
                if (cancelled) return;
                const width = canvas.width = canvas.offsetWidth || 380;
                const height = canvas.height = canvas.offsetHeight || 220;
                const elapsed = now - attemptStart;
                const isFinalAttempt = attemptIndex === totalAttempts - 1;
                const activeDuration = isFinalAttempt ? successDuration : failDuration;
                const rawProgress = Math.min(1, elapsed / activeDuration);
                const progress = isFinalAttempt ? rawProgress : Math.min(0.78, rawProgress * 0.85);

                ctx.clearRect(0, 0, width, height);

                const jitterAmp = isFailedState ? 14 : 6;
                const cx = width / 2 + Math.sin(elapsed * 0.008) * jitterAmp;
                const cy = height / 2 + Math.cos(elapsed * 0.006) * (jitterAmp * 0.7);
                const boxW = 112;
                const boxH = 132;
                const x0 = cx - boxW / 2;
                const y0 = cy - boxH / 2;

                const primaryColor = isFailedState ? '#ef4444' : (progress > 0.85 ? '#4ade80' : '#22c55e');
                const faintColor = isFailedState ? 'rgba(239, 68, 68, 0.45)' : 'rgba(74, 222, 128, 0.45)';

                // Synthetic wireframe head if no camera stream
                if (!mediaStream) {
                    ctx.strokeStyle = faintColor;
                    ctx.lineWidth = 1.4;
                    ctx.beginPath();
                    ctx.ellipse(cx, cy, 42, 54, 0, 0, Math.PI * 2);
                    ctx.stroke();

                    ctx.beginPath();
                    ctx.moveTo(cx - 28, cy - 12);
                    ctx.lineTo(cx - 8, cy - 12);
                    ctx.moveTo(cx + 8, cy - 12);
                    ctx.lineTo(cx + 28, cy - 12);
                    ctx.moveTo(cx, cy - 14);
                    ctx.lineTo(cx - 5, cy + 12);
                    ctx.lineTo(cx + 5, cy + 12);
                    ctx.moveTo(cx - 16, cy + 28);
                    ctx.quadraticCurveTo(cx, cy + 36, cx + 16, cy + 28);
                    ctx.stroke();
                }

                // Corner target brackets
                ctx.strokeStyle = primaryColor;
                ctx.lineWidth = 2;
                const c = 16;
                ctx.beginPath();
                ctx.moveTo(x0, y0 + c); ctx.lineTo(x0, y0); ctx.lineTo(x0 + c, y0);
                ctx.moveTo(x0 + boxW - c, y0); ctx.lineTo(x0 + boxW, y0); ctx.lineTo(x0 + boxW, y0 + c);
                ctx.moveTo(x0, y0 + boxH - c); ctx.lineTo(x0, y0 + boxH); ctx.lineTo(x0 + c, y0 + boxH);
                ctx.moveTo(x0 + boxW - c, y0 + boxH); ctx.lineTo(x0 + boxW, y0 + boxH); ctx.lineTo(x0 + boxW, y0 + boxH - c);
                ctx.stroke();

                // Random facial landmark nodes
                const nodes = [
                    [cx - 18, cy - 14], [cx + 18, cy - 14],
                    [cx, cy + 4], [cx - 14, cy + 26], [cx + 14, cy + 26],
                    [cx - 32, cy - 4], [cx + 32, cy - 4],
                ];
                nodes.forEach(([nx, ny], idx) => {
                    const jitterX = Math.sin(elapsed * 0.02 + idx) * (isFailedState ? 8 : (1 - progress) * 4);
                    const jitterY = Math.cos(elapsed * 0.02 + idx) * (isFailedState ? 8 : (1 - progress) * 4);
                    ctx.fillStyle = primaryColor;
                    ctx.fillRect(nx + jitterX - 2, ny + jitterY - 2, 4, 4);
                });

                // Mesh lines
                ctx.strokeStyle = faintColor;
                ctx.lineWidth = 1;
                ctx.beginPath();
                ctx.moveTo(nodes[0][0], nodes[0][1]);
                ctx.lineTo(nodes[1][0], nodes[1][1]);
                ctx.lineTo(nodes[2][0], nodes[2][1]);
                ctx.closePath();
                ctx.moveTo(nodes[2][0], nodes[2][1]);
                ctx.lineTo(nodes[3][0], nodes[3][1]);
                ctx.lineTo(nodes[4][0], nodes[4][1]);
                ctx.closePath();
                ctx.stroke();

                // Telemetry text
                ctx.fillStyle = primaryColor;
                ctx.font = '10px monospace';
                const hex = Math.floor(Math.random() * 0xffff).toString(16).padStart(4, '0').toUpperCase();
                const pctText = isFailedState ? 'ERR_MISMATCH' : `${(progress * 99.8).toFixed(1)}%`;
                ctx.fillText(`VEC_0x${hex} // ${pctText}`, x0, y0 - 6);

                if (progressBar) {
                    progressBar.style.width = `${Math.round(progress * 100)}%`;
                }

                rafId = requestAnimationFrame(drawHud);
            };

            rafId = requestAnimationFrame(drawHud);

            const failMessages = [
                'ERR: FACIAL VECTOR DRIFT DETECTED (CONFIDENCE 41.2%)',
                'ERR: RETINA HASH MISMATCH — RECALIBRATING MATRIX...',
            ];

            const runAttempt = (idx) => {
                if (cancelled) return;
                attemptIndex = idx;
                attemptStart = performance.now();
                isFailedState = false;
                if (container) container.classList.remove('is-failed');

                const isFinal = idx === totalAttempts - 1;
                if (badge) badge.textContent = `FACE_ID // ATTEMPT ${idx + 1}/${totalAttempts}`;
                if (statusEl) statusEl.textContent = `STATUS: SCANNING BIOMETRICS (ATTEMPT ${idx + 1}/${totalAttempts})...`;
                appendLog(`INITIATING BIOMETRIC PASS #${idx + 1}...`);

                if (!isFinal) {
                    timers.push(setTimeout(() => {
                        if (cancelled) return;
                        appendLog('EXTRACTING 68-POINT FACIAL MESH...');
                    }, 350));

                    timers.push(setTimeout(() => {
                        if (cancelled) return;
                        isFailedState = true;
                        if (container) container.classList.add('is-failed');
                        if (badge) badge.textContent = `ACCESS DENIED // RETRYING`;
                        if (statusEl) statusEl.textContent = 'STATUS: BIOMETRIC MISMATCH — RETRYING...';
                        appendLog(failMessages[idx % failMessages.length]);
                    }, failDuration));

                    timers.push(setTimeout(() => {
                        runAttempt(idx + 1);
                    }, failDuration + pauseAfterFail));
                } else {
                    const successSteps = [
                        [200, 'LOCKING 68-POINT FACIAL LANDMARKS...', 'FACE_ID // MAPPING'],
                        [700, 'COMPUTING 128-D BIOMETRIC HASH: 0x9F4A...82C1', 'FACE_ID // HASHING'],
                        [1200, 'BYPASSING KERNEL DELETE LOCK [ROOT OVERRIDE]', 'FACE_ID // OVERRIDE'],
                        [1650, 'CONFIDENCE SCORE: 99.7% — IDENTITY VERIFIED', 'ACCESS GRANTED'],
                    ];

                    successSteps.forEach(([delay, msg, badgeText]) => {
                        timers.push(setTimeout(() => {
                            if (cancelled) return;
                            appendLog(msg);
                            if (badge) badge.textContent = badgeText;
                            if (statusEl) statusEl.textContent = `STATUS: ${badgeText}`;
                        }, delay));
                    });

                    timers.push(setTimeout(() => {
                        if (cancelled) return;
                        state.scanCleanup = null;
                        cleanup();
                        resolve();
                    }, successDuration));
                }
            };

            runAttempt(0);
        });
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
            confirmButton.textContent = 'Scanning...';

            try {
                await runHackerFaceScan();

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
                if (error.message === 'Scan cancelled') {
                    return;
                }
                closeDeleteModal();
                showAlert('error', error.message || 'Failed to delete task.');
            }
        });
    }
});

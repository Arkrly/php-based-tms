const App = (() => {
    const state = {
        profile: null,
        meta: {
            taskStatuses: [],
            taskPriorities: [],
            leaveStatuses: [],
        },
        tasks: [],
        leaves: [],
        users: [],
        currentTaskId: null,
    };

    const els = {};
    const modals = {};

    const cacheElements = () => {
        els.authView = $('[data-view="auth"]');
        els.dashboardView = $('[data-view="dashboard"]');
        els.loginForm = $('#loginForm');
        els.registerForm = $('#registerForm');
        els.logoutButtons = $('.js-logout');
        els.userDashboard = $('#userDashboard');
        els.adminDashboard = $('#adminDashboard');
        els.userTasksBody = $('#userTasksBody');
        els.adminTasksBody = $('#adminTasksBody');
        els.userLeavesBody = $('#userLeavesBody');
        els.adminLeavesBody = $('#adminLeavesBody');
        els.taskUserSelect = $('#taskUserSelect');
        els.taskForm = $('#taskForm');
        els.leaveForm = $('#leaveForm');
        els.statusForm = $('#statusForm');
        els.profileName = $('.js-profile-name');
        els.profileRole = $('.js-profile-role');
        els.refreshButtons = $('.js-refresh');
        els.heroCta = $('.js-cta');
        els.taskStats = $('#taskStats');
        els.leaveStats = $('#leaveStats');
        els.roleElements = $('[data-role]');
    };

    const initModals = () => {
        modals.task = new bootstrap.Modal('#taskModal');
        modals.leave = new bootstrap.Modal('#leaveModal');
        modals.status = new bootstrap.Modal('#statusModal');
    };

    const bindEvents = () => {
        els.loginForm.on('submit', async (event) => {
            event.preventDefault();
            const payload = Object.fromEntries(new FormData(event.currentTarget));
            try {
                await Api.login({
                    email: payload.email,
                    password: payload.password,
                    role: payload.role,
                });
                showToast('success', 'Welcome back!');
                await hydrate();
            } catch (error) {
                showToast('danger', error.message);
            }
        });

        els.registerForm.on('submit', async (event) => {
            event.preventDefault();
            const payload = Object.fromEntries(new FormData(event.currentTarget));
            try {
                await Api.register(payload);
                showToast('success', 'Account created, you are logged in.');
                await hydrate();
            } catch (error) {
                showToast('danger', error.message);
            }
        });

        els.logoutButtons.on('click', async (event) => {
            event.preventDefault();
            await Api.logout();
            showToast('info', 'Signed out');
            state.profile = null;
            state.tasks = [];
            state.leaves = [];
            state.users = [];
            render();
        });

        els.refreshButtons.on('click', async () => {
            await refreshData();
        });

        els.heroCta.on('click', () => {
            document.querySelector('#loginForm').scrollIntoView({ behavior: 'smooth' });
        });

        els.taskForm.on('submit', async (event) => {
            event.preventDefault();
            const payload = Object.fromEntries(new FormData(event.currentTarget));
            try {
                await Api.createTask({
                    userId: payload.userId,
                    title: payload.title,
                    description: payload.description,
                    startDate: payload.startDate,
                    endDate: payload.endDate,
                    priority: payload.priority,
                    status: payload.status,
                });
                modals.task.hide();
                event.currentTarget.reset();
                showToast('success', 'Task queued up!');
                await refreshData();
            } catch (error) {
                showToast('danger', error.message);
            }
        });

        els.leaveForm.on('submit', async (event) => {
            event.preventDefault();
            const payload = Object.fromEntries(new FormData(event.currentTarget));
            try {
                await Api.createLeave(payload);
                modals.leave.hide();
                event.currentTarget.reset();
                showToast('success', 'Leave request submitted');
                await refreshData('leaves');
            } catch (error) {
                showToast('danger', error.message);
            }
        });

        els.statusForm.on('submit', async (event) => {
            event.preventDefault();
            const payload = Object.fromEntries(new FormData(event.currentTarget));
            if (!state.currentTaskId) {
                return;
            }
            try {
                await Api.updateTaskStatus(state.currentTaskId, payload.status);
                modals.status.hide();
                event.currentTarget.reset();
                state.currentTaskId = null;
                showToast('success', 'Status updated');
                await refreshData('tasks');
            } catch (error) {
                showToast('danger', error.message);
            }
        });

        $(document).on('click', '.js-open-leave', () => modals.leave.show());
        $(document).on('click', '.js-open-task', () => modals.task.show());
        $(document).on('click', '.js-update-status', (event) => {
            const id = $(event.currentTarget).data('task');
            state.currentTaskId = id;
            modals.status.show();
        });

        $(document).on('click', '.js-delete-task', async (event) => {
            const id = $(event.currentTarget).data('task');
            if (!confirm('Delete this task?')) {
                return;
            }
            try {
                await Api.deleteTask(id);
                showToast('info', 'Task removed');
                await refreshData('tasks');
            } catch (error) {
                showToast('danger', error.message);
            }
        });

        $(document).on('click', '.js-leave-action', async (event) => {
            const button = $(event.currentTarget);
            const id = button.data('leave');
            const status = button.data('status');
            try {
                await Api.updateLeaveStatus(id, status);
                showToast('success', `Leave ${status}`);
                await refreshData('leaves');
            } catch (error) {
                showToast('danger', error.message);
            }
        });
    };

    const loadMeta = async () => {
        try {
            const meta = await Api.meta();
            state.meta = meta;
            populateStatusOptions();
        } catch (_error) {
            // meta is optional
        }
    };

    const populateStatusOptions = () => {
        const statusSelect = $('#statusSelect');
        if (statusSelect.length && state.meta.taskStatuses.length) {
            statusSelect.empty();
            state.meta.taskStatuses.forEach((status) => {
                statusSelect.append(`<option value="${status}">${status.replace('_', ' ')}</option>`);
            });
        }

        const taskStatusSelect = $('#taskStatus');
        if (taskStatusSelect.length && state.meta.taskStatuses.length) {
            taskStatusSelect.empty();
            state.meta.taskStatuses.forEach((status) => {
                taskStatusSelect.append(`<option value="${status}">${status.replace('_', ' ')}</option>`);
            });
        }

        const prioritySelect = $('#taskPriority');
        if (prioritySelect.length && state.meta.taskPriorities.length) {
            prioritySelect.empty();
            state.meta.taskPriorities.forEach((priority) => {
                prioritySelect.append(`<option value="${priority}">${priority}</option>`);
            });
        }
    };

    const hydrate = async () => {
        const profile = await Api.profile();
        if (!profile.authenticated) {
            state.profile = null;
            state.tasks = [];
            state.leaves = [];
            state.users = [];
            render();
            return;
        }

        state.profile = profile.user;
        await refreshData();
    };

    const refreshData = async (resource = 'all') => {
        if (!state.profile) {
            return;
        }

        const tasksPromise = ['all', 'tasks'].includes(resource) ? Api.tasks() : null;
        const leavesPromise = ['all', 'leaves'].includes(resource) ? Api.leaves() : null;
        const usersPromise = state.profile.role === 'admin' && ['all', 'users'].includes(resource)
            ? Api.users()
            : null;

        const [tasks, leaves, users] = await Promise.all([
            tasksPromise ? tasksPromise : Promise.resolve(null),
            leavesPromise ? leavesPromise : Promise.resolve(null),
            usersPromise ? usersPromise : Promise.resolve(null),
        ]);

        if (tasks) {
            state.tasks = tasks.tasks;
        }
        if (leaves) {
            state.leaves = leaves.leaves;
        }
        if (users) {
            state.users = users.users;
        }

        render();
    };

    const render = () => {
        if (!state.profile) {
            els.dashboardView.addClass('d-none');
            els.authView.removeClass('d-none');
            els.logoutButtons.addClass('d-none');
            return;
        }

        els.authView.addClass('d-none');
        els.dashboardView.removeClass('d-none');
        els.logoutButtons.removeClass('d-none');
        els.profileName.text(state.profile.name);
        els.profileRole.text(state.profile.role);
        els.roleElements.each(function () {
            const requiredRole = $(this).data('role');
            $(this).toggleClass('d-none', requiredRole !== state.profile.role);
        });

        if (state.profile.role === 'admin') {
            els.userDashboard.addClass('d-none');
            els.adminDashboard.removeClass('d-none');
            renderAdminView();
        } else {
            els.adminDashboard.addClass('d-none');
            els.userDashboard.removeClass('d-none');
            renderUserView();
        }
    };

    const renderUserView = () => {
        renderTasksTable(els.userTasksBody, state.tasks, { showAssignee: false, allowStatus: true });
        renderLeavesTable(els.userLeavesBody, state.leaves, { showRequester: false, allowActions: false });
        renderStats();
    };

    const renderAdminView = () => {
        renderTasksTable(els.adminTasksBody, state.tasks, { showAssignee: true, allowStatus: false, allowDelete: true });
        renderLeavesTable(els.adminLeavesBody, state.leaves, { showRequester: true, allowActions: true });
        renderUserSelect();
        renderStats();
    };

    const renderUserSelect = () => {
        if (!els.taskUserSelect.length) {
            return;
        }
        els.taskUserSelect.empty();
        state.users.forEach((user) => {
            els.taskUserSelect.append(`<option value="${user.id}">${user.name}</option>`);
        });
    };

    const renderTasksTable = (target, tasks, options) => {
        const rows = tasks.map((task, index) => {
            const statusBadge = `<span class="badge-status ${task.status}">${task.status.replace('_', ' ')}</span>`;
            const priority = `<span class="priority-pill ${task.priority}">${task.priority}</span>`;
            const assignee = options.showAssignee ? `<div class="fw-medium text-white">${task.assignee_name || '—'}</div>` : '';

            const actions = [];
            if (options.allowStatus) {
                actions.push(`<button class="btn btn-sm btn-outline-light rounded-pill js-update-status" data-task="${task.id}">Update</button>`);
            }
            if (options.allowDelete) {
                actions.push(`<button class="btn btn-sm btn-outline-danger rounded-pill js-delete-task" data-task="${task.id}">Delete</button>`);
            }

            return `<tr>
                <td>${index + 1}</td>
                <td>
                    <div class="fw-semibold">${task.title}</div>
                    <small class="text-muted">${task.description}</small>
                </td>
                <td>
                    <div>${task.start_date}</div>
                    <div class="text-muted">${task.end_date}</div>
                </td>
                <td>${statusBadge}</td>
                <td>${priority}</td>
                ${options.showAssignee ? `<td>${assignee}</td>` : ''}
                <td class="text-end">${actions.join(' ')}</td>
            </tr>`;
        });

        target.html(rows.join(''));

        if (!rows.length) {
            const columns = options.showAssignee ? 7 : 6;
            target.html(`<tr><td colspan="${columns}" class="text-center text-muted py-4">No tasks yet.</td></tr>`);
        }
    };

    const renderLeavesTable = (target, leaves, options) => {
        const rows = leaves.map((leave, index) => {
            const statusBadge = `<span class="badge-status ${leave.status}">${leave.status}</span>`;
            const actions = options.allowActions ? `
                <div class="btn-group btn-group-sm">
                    <button class="btn btn-outline-success js-leave-action" data-leave="${leave.id}" data-status="approved">Approve</button>
                    <button class="btn btn-outline-danger js-leave-action" data-leave="${leave.id}" data-status="rejected">Reject</button>
                </div>
            ` : '';

            const cells = [
                `<td>${index + 1}</td>`,
                `<td><div class="fw-semibold">${leave.subject}</div><small class="text-muted">${leave.message}</small></td>`,
            ];

            if (options.showRequester) {
                cells.push(`<td>${leave.requester_name || '—'}</td>`);
            }

            cells.push(`<td>${statusBadge}</td>`);
            cells.push(`<td>${new Date(leave.created_at).toLocaleDateString()}</td>`);

            if (options.allowActions) {
                cells.push(`<td class="text-end">${actions}</td>`);
            }

            return `<tr>${cells.join('')}</tr>`;
        });

        target.html(rows.join(''));

        if (!rows.length) {
            const baseColumns = 4 + (options.showRequester ? 1 : 0) + (options.allowActions ? 1 : 0);
            const columns = baseColumns;
            target.html(`<tr><td colspan="${columns}" class="text-center text-muted py-4">No leave requests.</td></tr>`);
        }
    };

    const renderStats = () => {
        if (!state.tasks.length) {
            els.taskStats.text('0 tasks in queue');
        } else {
            const completed = state.tasks.filter((task) => task.status === 'completed').length;
            els.taskStats.text(`${completed}/${state.tasks.length} tasks completed`);
        }

        if (!state.leaves.length) {
            els.leaveStats.text('No leave requests');
        } else {
            const pending = state.leaves.filter((leave) => leave.status === 'pending').length;
            els.leaveStats.text(`${pending} leave requests pending`);
        }
    };

    const showToast = (variant, message) => {
        const container = $('#toastContainer');
        const id = `toast-${Date.now()}`;
        const toast = $(`
            <div class="toast text-bg-${variant} border-0" id="${id}" role="alert" aria-live="assertive" aria-atomic="true">
                <div class="d-flex">
                    <div class="toast-body">${message}</div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
            </div>
        `);
        container.append(toast);
        new bootstrap.Toast(toast[0], { delay: 3500 }).show();
    };

    const init = async () => {
        cacheElements();
        initModals();
        bindEvents();
        await loadMeta();
        await hydrate();
    };

    return { init };
})();

$(document).ready(() => {
    App.init().catch((error) => console.error(error));
});

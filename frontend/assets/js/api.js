const Api = (() => {
    const base = '/api';

    const request = async (path, { method = 'GET', body, headers = {} } = {}) => {
        const config = {
            method,
            headers: {
                'Accept': 'application/json',
                ...headers,
            },
            credentials: 'include',
        };

        if (body !== undefined) {
            config.body = JSON.stringify(body);
            config.headers['Content-Type'] = 'application/json';
        }

        const response = await fetch(`${base}${path}`, config);
        let data = null;
        try {
            data = await response.json();
        } catch (error) {
            data = { message: 'Unexpected server response' };
        }

        if (!response.ok) {
            const error = new Error(data.message || 'Request failed');
            error.status = response.status;
            error.details = data;
            throw error;
        }

        return data;
    };

    return {
        login: (payload) => request('/auth/login', { method: 'POST', body: payload }),
        register: (payload) => request('/auth/register', { method: 'POST', body: payload }),
        logout: () => request('/auth/logout', { method: 'POST' }),
        profile: () => request('/profile'),
        meta: () => request('/meta'),
        users: () => request('/users'),
        tasks: () => request('/tasks'),
        createTask: (payload) => request('/tasks', { method: 'POST', body: payload }),
        updateTask: (id, payload) => request(`/tasks/${id}`, { method: 'PUT', body: payload }),
        updateTaskStatus: (id, status) => request(`/tasks/${id}/status`, { method: 'PATCH', body: { status } }),
        deleteTask: (id) => request(`/tasks/${id}`, { method: 'DELETE' }),
        leaves: () => request('/leaves'),
        createLeave: (payload) => request('/leaves', { method: 'POST', body: payload }),
        updateLeaveStatus: (id, status) => request(`/leaves/${id}`, { method: 'PATCH', body: { status } }),
    };
})();

const AdminAPI = {
    async request(url, options = {}) {
        const config = {
            method: options.method || 'GET',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': document
                    .querySelector('meta[name="csrf-token"]')
                    ?.getAttribute('content'),
                ...(options.headers || {})
            },
            ...options
        };

        if (config.body && !(config.body instanceof FormData)) {
            config.headers['Content-Type'] = 'application/json';
            config.body = JSON.stringify(config.body);
        }

        const response = await fetch(url, config);

        const result = await response.json().catch(() => ({}));

        if (!response.ok) {
            if (response.status === 422) {
                throw {
                    type: 'validation',
                    errors: result.errors || {},
                    message: result.message
                };
            }

            if (response.status === 401 || response.status === 419) {
                throw {
                    type: 'auth',
                    message: 'Your session has expired. Please log in again.'
                };
            }

            throw {
                type: 'server',
                message: result.message || 'Something went wrong.'
            };
        }

        return result;
    },

    get(url) {
        return this.request(url);
    },

    post(url, data) {
        return this.request(url, {
            method: 'POST',
            body: data
        });
    },

    put(url, data) {
        return this.request(url, {
            method: 'PUT',
            body: data
        });
    },

    patch(url, data) {
        return this.request(url, {
            method: 'PATCH',
            body: data
        });
    },

    delete(url) {
        return this.request(url, {
            method: 'DELETE'
        });
    }
};
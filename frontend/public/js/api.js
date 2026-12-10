/**
 * Minimal API client for the Catalog backend.
 *
 * - JWT lives in localStorage (catalog.token / catalog.user)
 * - Normalises the backend's consistent JSON envelope into
 *   { ok, status, message, data, meta, errors }
 * - On a 401 from a protected page, clears the session and redirects to /login.
 */
const Api = {
    get base() {
        return (window.APP_CONFIG && window.APP_CONFIG.apiBase) || '/api';
    },

    get token() {
        return localStorage.getItem('catalog.token');
    },
    set token(value) {
        value ? localStorage.setItem('catalog.token', value) : localStorage.removeItem('catalog.token');
    },

    get user() {
        try {
            return JSON.parse(localStorage.getItem('catalog.user'));
        } catch {
            return null;
        }
    },
    set user(value) {
        value ? localStorage.setItem('catalog.user', JSON.stringify(value)) : localStorage.removeItem('catalog.user');
    },

    async request(path, { method = 'GET', body = null, query = null } = {}) {
        let url = this.base + path;

        if (query) {
            const params = new URLSearchParams();
            Object.entries(query).forEach(([key, value]) => {
                if (value !== null && value !== undefined && value !== '') {
                    params.set(key, value);
                }
            });
            const qs = params.toString();
            if (qs) url += '?' + qs;
        }

        const headers = { Accept: 'application/json' };
        if (body !== null) headers['Content-Type'] = 'application/json';
        if (this.token) headers.Authorization = 'Bearer ' + this.token;

        let res;
        try {
            res = await fetch(url, {
                method,
                headers,
                body: body !== null ? JSON.stringify(body) : null,
            });
        } catch {
            return {
                ok: false,
                status: 0,
                message: 'Cannot reach the API — is the backend running at ' + this.base + '?',
                data: null,
                meta: null,
                errors: {},
            };
        }

        let json = null;
        try {
            json = await res.json();
        } catch {
            /* non-JSON response (proxy error page, etc.) */
        }

        // Expired/blacklisted token on a protected page → back to login.
        const onAuthPage = location.pathname === '/login' || location.pathname === '/register';
        if (res.status === 401 && !onAuthPage) {
            this.token = null;
            this.user = null;
            location.replace('/login');
        }

        return {
            ok: res.ok,
            status: res.status,
            message: (json && json.message) || '',
            data: json && 'data' in json ? json.data : null,
            meta: (json && json.meta) || null,
            errors: (json && json.errors) || {},
        };
    },

    get(path, query) {
        return this.request(path, { query });
    },
    post(path, body) {
        return this.request(path, { method: 'POST', body });
    },
    put(path, body) {
        return this.request(path, { method: 'PUT', body });
    },
    del(path) {
        return this.request(path, { method: 'DELETE' });
    },
};

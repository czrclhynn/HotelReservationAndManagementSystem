// Small client for the Garden Stay JSON API. Every call sends the session cookie
// and, for writes, the CSRF token from GET /api/session.
const hotelApi = (() => {
    const base = 'api';
    let csrfToken = null;

    async function request(method, path, body) {
        const headers = { Accept: 'application/json' };
        if (body !== undefined) {
            headers['Content-Type'] = 'application/json';
        }
        if (!['GET', 'HEAD'].includes(method)) {
            if (!csrfToken) {
                await loadSession();
            }
            headers['X-CSRF-Token'] = csrfToken;
        }
        let response;
        try {
            response = await fetch(`${base}${path}`, {
                method,
                headers,
                credentials: 'same-origin',
                body: body === undefined ? undefined : JSON.stringify(body),
            });
        } catch (networkError) {
            const error = new Error('Could not reach the server. Check your connection and try again.');
            error.status = 0;
            throw error;
        }
        const payload = await response.json().catch(() => ({}));
        if (!response.ok) {
            const error = new Error(payload.error || `Request failed with status ${response.status}.`);
            error.status = response.status;
            throw error;
        }
        return payload;
    }

    async function loadSession() {
        const session = await request('GET', '/session');
        csrfToken = session.data.csrf_token;
        return session.data;
    }

    return {
        request,
        loadSession,
        get: (path) => request('GET', path),
        post: (path, body) => request('POST', path, body ?? {}),
        put: (path, body) => request('PUT', path, body ?? {}),
        patch: (path, body) => request('PATCH', path, body ?? {}),
        delete: (path) => request('DELETE', path),
    };
})();

/**
 * Global app wiring:
 * - Alpine.store('auth') is the shared auth state (the Blade equivalent of
 *   Pinia/Vuex or Redux/Context — one store, subscribed to by the navbar).
 * - logout() invalidates the JWT through the API and clears local state.
 * - A lightweight page guard: protected pages redirect guests to /login.
 *   (The API itself re-verifies the JWT on every request.)
 */

document.addEventListener('alpine:init', () => {
    Alpine.store('auth', {
        user: Api.user,

        get isAuthed() {
            return Boolean(Api.token);
        },

        hydrate(user) {
            this.user = user;
        },

        signOut() {
            this.user = null;
        },
    });
});

async function logout() {
    try {
        await Api.post('/auth/logout');
    } catch {
        /* best effort — clear locally regardless */
    }

    Api.token = null;
    Api.user = null;

    if (window.Alpine && Alpine.store('auth')) {
        Alpine.store('auth').signOut();
    }

    location.href = '/login';
}

document.addEventListener('DOMContentLoaded', () => {
    const path = location.pathname;
    const authed = Boolean(Api.token);
    const onAuthPage = path === '/login' || path === '/register';

    if (!authed && !onAuthPage) {
        location.replace('/login');
    } else if (authed && onAuthPage) {
        location.replace('/books');
    }
});

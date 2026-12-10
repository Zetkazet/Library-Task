/**
 * Login & register pages: client-side validation first, then the backend
 * API handles the JWT; any 422 field errors from the API are mapped back
 * onto the form inputs.
 */

const EMAIL_RE = /^[^@\s]+@[^@\s]+\.[^@\s]+$/;

document.addEventListener('DOMContentLoaded', () => {
    const loginForm = document.getElementById('login-form');
    if (loginForm) {
        loginForm.addEventListener('submit', (e) => {
            e.preventDefault();
            submitLogin(loginForm);
        });
    }

    const registerForm = document.getElementById('register-form');
    if (registerForm) {
        registerForm.addEventListener('submit', (e) => {
            e.preventDefault();
            submitRegister(registerForm);
        });
    }
});

function val(form, name) {
    const el = form.querySelector('[name="' + name + '"]');
    return el ? el.value.trim() : '';
}

function finishAuth(form, res) {
    const alertEl = document.getElementById('auth-alert');
    UI.clearFieldErrors(form);

    if (res.ok) {
        Api.token = res.data.token;
        Api.user = res.data.user;

        if (window.Alpine && Alpine.store('auth')) {
            Alpine.store('auth').hydrate(res.data.user);
        }

        location.href = '/books';
        return;
    }

    UI.showAlert(alertEl, res.message || 'Something went wrong.');
    UI.setFieldErrors(form, res.errors);
}

async function submitLogin(form) {
    const errors = {};
    const email = val(form, 'email');
    const password = val(form, 'password');

    if (!email) errors.email = 'Email is required.';
    else if (!EMAIL_RE.test(email)) errors.email = 'Enter a valid email address.';
    if (!password) errors.password = 'Password is required.';

    UI.showAlert(document.getElementById('auth-alert'), '');
    UI.setFieldErrors(form, errors);
    if (Object.keys(errors).length) return;

    finishAuth(form, await Api.post('/auth/login', { email, password }));
}

async function submitRegister(form) {
    const errors = {};
    const name = val(form, 'name');
    const email = val(form, 'email');
    const password = val(form, 'password');
    const confirmation = val(form, 'password_confirmation');

    if (!name) errors.name = 'Name is required.';
    else if (name.length < 2) errors.name = 'Name must be at least 2 characters.';
    else if (name.length > 100) errors.name = 'Name must be at most 100 characters.';

    if (!email) errors.email = 'Email is required.';
    else if (!EMAIL_RE.test(email)) errors.email = 'Enter a valid email address.';

    if (!password) errors.password = 'Password is required.';
    else if (password.length < 8) errors.password = 'Password must be at least 8 characters.';
    else if (password.length > 72) errors.password = 'Password must be at most 72 characters.';

    if (confirmation !== password) errors.password_confirmation = 'The password confirmation does not match.';

    UI.showAlert(document.getElementById('auth-alert'), '');
    UI.setFieldErrors(form, errors);
    if (Object.keys(errors).length) return;

    finishAuth(form, await Api.post('/auth/register', {
        name,
        email,
        password,
        password_confirmation: confirmation,
    }));
}

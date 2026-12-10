/**
 * Authors page: paginated list with name/email search and sorting —
 * plus create/edit (modal) and delete via the API.
 */
const AuthorsPage = {
    state: { q: '', sortBy: 'name', sortDir: 'asc', page: 1, perPage: 10 },
    editingId: null,
    modal: null,

    init() {
        this.modal = new bootstrap.Modal(document.getElementById('author-modal'));
        this.readUrlState();
        this.syncInputs();
        this.bindEvents();
        this.load();
    },

    readUrlState() {
        const p = new URLSearchParams(location.search);
        this.state.q = p.get('q') || '';
        this.state.sortBy = p.get('sort_by') || 'name';
        this.state.sortDir = p.get('sort_dir') === 'desc' ? 'desc' : 'asc';
        this.state.page = Math.max(1, parseInt(p.get('page') || '1', 10) || 1);
        this.state.perPage = parseInt(p.get('per_page') || '10', 10) || 10;
    },

    syncInputs() {
        document.getElementById('f-q').value = this.state.q;
        document.getElementById('f-sort').value = this.state.sortBy;
        document.getElementById('f-dir').value = this.state.sortDir;
        document.getElementById('f-perpage').value = String(this.state.perPage);
    },

    syncUrl() {
        const params = new URLSearchParams();
        if (this.state.q) params.set('q', this.state.q);
        if (this.state.sortBy !== 'name') params.set('sort_by', this.state.sortBy);
        if (this.state.sortDir !== 'asc') params.set('sort_dir', this.state.sortDir);
        if (this.state.page !== 1) params.set('page', this.state.page);
        if (this.state.perPage !== 10) params.set('per_page', this.state.perPage);
        const qs = params.toString();
        history.replaceState(null, '', qs ? '?' + qs : location.pathname);
    },

    bindEvents() {
        document.getElementById('f-apply').addEventListener('click', () => {
            this.state.q = document.getElementById('f-q').value.trim();
            this.state.sortBy = document.getElementById('f-sort').value;
            this.state.sortDir = document.getElementById('f-dir').value;
            this.state.perPage = parseInt(document.getElementById('f-perpage').value, 10) || 10;
            this.state.page = 1;
            this.syncUrl();
            this.load();
        });

        document.getElementById('f-reset').addEventListener('click', () => {
            Object.assign(this.state, { q: '', sortBy: 'name', sortDir: 'asc', page: 1, perPage: 10 });
            this.syncInputs();
            this.syncUrl();
            this.load();
        });

        document.getElementById('btn-add').addEventListener('click', () => this.openModal(null));

        document.getElementById('author-form').addEventListener('submit', (e) => {
            e.preventDefault();
            this.submit();
        });
    },

    async load() {
        const rows = document.getElementById('rows');
        const alertEl = document.getElementById('list-alert');

        rows.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-4">Loading\u2026</td></tr>';

        const res = await Api.get('/authors', {
            q: this.state.q,
            sort_by: this.state.sortBy,
            sort_dir: this.state.sortDir,
            page: this.state.page,
            per_page: this.state.perPage,
        });

        if (!res.ok) {
            rows.innerHTML = '<tr><td colspan="6" class="text-center text-danger py-4">Failed to load authors.</td></tr>';
            UI.showAlert(alertEl, res.message || 'Failed to load authors.');
            return;
        }

        UI.showAlert(alertEl, '');
        UI.pageInfo(document.getElementById('page-info'), res.meta);
        UI.renderPager(document.getElementById('pager'), res.meta, (page) => {
            this.state.page = page;
            this.syncUrl();
            this.load();
        });

        const authors = res.data || [];

        if (!authors.length) {
            rows.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-4">No authors found.</td></tr>';
            return;
        }

        rows.innerHTML = authors.map((author) => this.row(author)).join('');

        rows.querySelectorAll('button[data-edit]').forEach((btn) => {
            btn.addEventListener('click', () => {
                this.openModal(authors.find((a) => String(a.id) === btn.dataset.edit));
            });
        });
        rows.querySelectorAll('button[data-del]').forEach((btn) => {
            btn.addEventListener('click', () => {
                this.remove(authors.find((a) => String(a.id) === btn.dataset.del));
            });
        });
    },

    row(author) {
        return '<tr>'
            + '<td class="text-muted">' + author.id + '</td>'
            + '<td class="fw-semibold">' + UI.esc(author.name) + '</td>'
            + '<td class="text-muted">' + UI.esc(author.email) + '</td>'
            + '<td>' + (author.birth_date ? UI.esc(author.birth_date.slice(0, 10)) : '\u2014') + '</td>'
            + '<td class="text-end"><span class="badge text-bg-secondary">' + (author.books_count ?? 0) + '</span></td>'
            + '<td class="text-end text-nowrap">'
            + '<button class="btn btn-sm btn-outline-secondary me-1" data-edit="' + author.id + '">Edit</button>'
            + '<button class="btn btn-sm btn-outline-danger" data-del="' + author.id + '">Delete</button>'
            + '</td></tr>';
    },

    openModal(author) {
        this.editingId = author ? author.id : null;

        const form = document.getElementById('author-form');
        UI.clearFieldErrors(form);
        UI.showAlert(document.getElementById('author-form-alert'), '');

        document.getElementById('author-modal-title').textContent = author ? 'Edit Author' : 'Add Author';
        document.getElementById('a-name').value = author ? author.name : '';
        document.getElementById('a-email').value = author ? author.email : '';
        document.getElementById('a-birth').value = author && author.birth_date ? author.birth_date.slice(0, 10) : '';
        document.getElementById('a-bio').value = author && author.bio ? author.bio : '';

        this.modal.show();
    },

    validate() {
        const errors = {};

        const name = document.getElementById('a-name').value.trim();
        const email = document.getElementById('a-email').value.trim();
        const birth = document.getElementById('a-birth').value;

        if (!name) errors.name = 'Name is required.';
        else if (name.length > 150) errors.name = 'Name must be at most 150 characters.';

        if (!email) errors.email = 'Email is required.';
        else if (!EMAIL_RE.test(email)) errors.email = 'Enter a valid email address.';

        if (birth && birth > new Date().toISOString().slice(0, 10)) {
            errors.birth_date = 'Birth date must be in the past.';
        }

        return errors;
    },

    async submit() {
        const form = document.getElementById('author-form');
        const errors = this.validate();
        UI.setFieldErrors(form, errors);
        if (Object.keys(errors).length) return;

        const payload = {
            name: document.getElementById('a-name').value.trim(),
            email: document.getElementById('a-email').value.trim(),
            birth_date: document.getElementById('a-birth').value || null,
            bio: document.getElementById('a-bio').value.trim() || null,
        };

        const res = this.editingId
            ? await Api.put('/authors/' + this.editingId, payload)
            : await Api.post('/authors', payload);

        if (!res.ok) {
            UI.showAlert(document.getElementById('author-form-alert'), res.message || 'Could not save the author.');
            UI.setFieldErrors(form, res.errors);
            return;
        }

        this.modal.hide();
        this.load();
    },

    async remove(author) {
        if (!window.confirm('Delete "' + author.name + '"?')) return;

        const res = await Api.del('/authors/' + author.id);
        UI.showAlert(document.getElementById('list-alert'), res.ok ? '' : (res.message || 'Could not delete the author.'));
        if (res.ok) this.load();
    },
};

document.addEventListener('DOMContentLoaded', () => AuthorsPage.init());

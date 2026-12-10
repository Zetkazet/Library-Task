/**
 * Publishers page: paginated list with name search and sorting —
 * plus create/edit (modal) and delete via the API.
 */
const PublishersPage = {
    state: { q: '', sortBy: 'name', sortDir: 'asc', page: 1, perPage: 10 },
    editingId: null,
    modal: null,

    init() {
        this.modal = new bootstrap.Modal(document.getElementById('publisher-modal'));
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

        document.getElementById('publisher-form').addEventListener('submit', (e) => {
            e.preventDefault();
            this.submit();
        });
    },

    async load() {
        const rows = document.getElementById('rows');
        const alertEl = document.getElementById('list-alert');

        rows.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-4">Loading\u2026</td></tr>';

        const res = await Api.get('/publishers', {
            q: this.state.q,
            sort_by: this.state.sortBy,
            sort_dir: this.state.sortDir,
            page: this.state.page,
            per_page: this.state.perPage,
        });

        if (!res.ok) {
            rows.innerHTML = '<tr><td colspan="6" class="text-center text-danger py-4">Failed to load publishers.</td></tr>';
            UI.showAlert(alertEl, res.message || 'Failed to load publishers.');
            return;
        }

        UI.showAlert(alertEl, '');
        UI.pageInfo(document.getElementById('page-info'), res.meta);
        UI.renderPager(document.getElementById('pager'), res.meta, (page) => {
            this.state.page = page;
            this.syncUrl();
            this.load();
        });

        const publishers = res.data || [];

        if (!publishers.length) {
            rows.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-4">No publishers found.</td></tr>';
            return;
        }

        rows.innerHTML = publishers.map((publisher) => this.row(publisher)).join('');

        rows.querySelectorAll('button[data-edit]').forEach((btn) => {
            btn.addEventListener('click', () => {
                this.openModal(publishers.find((p) => String(p.id) === btn.dataset.edit));
            });
        });
        rows.querySelectorAll('button[data-del]').forEach((btn) => {
            btn.addEventListener('click', () => {
                this.remove(publishers.find((p) => String(p.id) === btn.dataset.del));
            });
        });
    },

    row(publisher) {
        const description = publisher.description
            ? (publisher.description.length > 60
                ? publisher.description.slice(0, 60) + '\u2026'
                : publisher.description)
            : '\u2014';

        return '<tr>'
            + '<td class="text-muted">' + publisher.id + '</td>'
            + '<td class="fw-semibold">' + UI.esc(publisher.name) + '</td>'
            + '<td>' + (publisher.established_year ?? '\u2014') + '</td>'
            + '<td class="text-muted small">' + UI.esc(description) + '</td>'
            + '<td class="text-end"><span class="badge text-bg-secondary">' + (publisher.books_count ?? 0) + '</span></td>'
            + '<td class="text-end text-nowrap">'
            + '<button class="btn btn-sm btn-outline-secondary me-1" data-edit="' + publisher.id + '">Edit</button>'
            + '<button class="btn btn-sm btn-outline-danger" data-del="' + publisher.id + '">Delete</button>'
            + '</td></tr>';
    },

    openModal(publisher) {
        this.editingId = publisher ? publisher.id : null;

        const form = document.getElementById('publisher-form');
        UI.clearFieldErrors(form);
        UI.showAlert(document.getElementById('publisher-form-alert'), '');

        document.getElementById('publisher-modal-title').textContent = publisher ? 'Edit Publisher' : 'Add Publisher';
        document.getElementById('p-name').value = publisher ? publisher.name : '';
        document.getElementById('p-year').value = publisher && publisher.established_year ? publisher.established_year : '';
        document.getElementById('p-description').value = publisher && publisher.description ? publisher.description : '';

        this.modal.show();
    },

    validate() {
        const errors = {};
        const maxYear = new Date().getFullYear() + 1;

        const name = document.getElementById('p-name').value.trim();
        const year = document.getElementById('p-year').value;

        if (!name) errors.name = 'Name is required.';
        else if (name.length > 150) errors.name = 'Name must be at most 150 characters.';

        if (year !== '' && (!Number.isInteger(Number(year)) || Number(year) < 1000 || Number(year) > maxYear)) {
            errors.established_year = 'Year must be between 1000 and ' + maxYear + '.';
        }

        return errors;
    },

    async submit() {
        const form = document.getElementById('publisher-form');
        const errors = this.validate();
        UI.setFieldErrors(form, errors);
        if (Object.keys(errors).length) return;

        const payload = {
            name: document.getElementById('p-name').value.trim(),
            established_year: document.getElementById('p-year').value === '' ? null : Number(document.getElementById('p-year').value),
            description: document.getElementById('p-description').value.trim() || null,
        };

        const res = this.editingId
            ? await Api.put('/publishers/' + this.editingId, payload)
            : await Api.post('/publishers', payload);

        if (!res.ok) {
            UI.showAlert(document.getElementById('publisher-form-alert'), res.message || 'Could not save the publisher.');
            UI.setFieldErrors(form, res.errors);
            return;
        }

        this.modal.hide();
        this.load();
    },

    async remove(publisher) {
        if (!window.confirm('Delete "' + publisher.name + '"?')) return;

        const res = await Api.del('/publishers/' + publisher.id);
        UI.showAlert(document.getElementById('list-alert'), res.ok ? '' : (res.message || 'Could not delete the publisher.'));
        if (res.ok) this.load();
    },
};

document.addEventListener('DOMContentLoaded', () => PublishersPage.init());

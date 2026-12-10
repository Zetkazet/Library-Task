/**
 * Books page: paginated list with title search, author/publisher filters,
 * sorting — plus create/edit (modal) and delete via the API.
 * URL query string mirrors the list state (shareable/bookmarkable views).
 */
const BooksPage = {
    state: { q: '', authorId: '', publisherId: '', sortBy: 'title', sortDir: 'asc', page: 1, perPage: 10 },
    editingId: null,
    modal: null,

    init() {
        this.modal = new bootstrap.Modal(document.getElementById('book-modal'));
        this.readUrlState();
        this.syncInputs();
        this.bindEvents();
        this.loadOptions();
        this.load();
    },

    readUrlState() {
        const p = new URLSearchParams(location.search);
        this.state.q = p.get('q') || '';
        this.state.authorId = p.get('author_id') || '';
        this.state.publisherId = p.get('publisher_id') || '';
        this.state.sortBy = p.get('sort_by') || 'title';
        this.state.sortDir = p.get('sort_dir') === 'desc' ? 'desc' : 'asc';
        this.state.page = Math.max(1, parseInt(p.get('page') || '1', 10) || 1);
        this.state.perPage = parseInt(p.get('per_page') || '10', 10) || 10;
    },

    syncInputs() {
        document.getElementById('f-q').value = this.state.q;
        document.getElementById('f-author').value = this.state.authorId;
        document.getElementById('f-publisher').value = this.state.publisherId;
        document.getElementById('f-sort').value = this.state.sortBy;
        document.getElementById('f-dir').value = this.state.sortDir;
        document.getElementById('f-perpage').value = String(this.state.perPage);
    },

    syncUrl() {
        const params = new URLSearchParams();
        if (this.state.q) params.set('q', this.state.q);
        if (this.state.authorId) params.set('author_id', this.state.authorId);
        if (this.state.publisherId) params.set('publisher_id', this.state.publisherId);
        if (this.state.sortBy !== 'title') params.set('sort_by', this.state.sortBy);
        if (this.state.sortDir !== 'asc') params.set('sort_dir', this.state.sortDir);
        if (this.state.page !== 1) params.set('page', this.state.page);
        if (this.state.perPage !== 10) params.set('per_page', this.state.perPage);
        const qs = params.toString();
        history.replaceState(null, '', qs ? '?' + qs : location.pathname);
    },

    bindEvents() {
        document.getElementById('f-apply').addEventListener('click', () => {
            this.state.q = document.getElementById('f-q').value.trim();
            this.state.authorId = document.getElementById('f-author').value;
            this.state.publisherId = document.getElementById('f-publisher').value;
            this.state.sortBy = document.getElementById('f-sort').value;
            this.state.sortDir = document.getElementById('f-dir').value;
            this.state.perPage = parseInt(document.getElementById('f-perpage').value, 10) || 10;
            this.state.page = 1;
            this.syncUrl();
            this.load();
        });

        document.getElementById('f-reset').addEventListener('click', () => {
            Object.assign(this.state, {
                q: '', authorId: '', publisherId: '', sortBy: 'title', sortDir: 'asc', page: 1, perPage: 10,
            });
            this.syncInputs();
            this.syncUrl();
            this.load();
        });

        document.getElementById('btn-add').addEventListener('click', () => this.openModal(null));

        document.getElementById('book-form').addEventListener('submit', (e) => {
            e.preventDefault();
            this.submit();
        });
    },

    /** Author/publisher selects (filters + modal) need the full option lists. */
    async loadOptions() {
        const [authors, publishers] = await Promise.all([
            Api.get('/authors', { per_page: 100, sort_by: 'name' }),
            Api.get('/publishers', { per_page: 100, sort_by: 'name' }),
        ]);

        const fill = (id, res, placeholder) => {
            const select = document.getElementById(id);
            select.innerHTML = '';
            select.appendChild(new Option(placeholder, ''));
            ((res && res.data) || []).forEach((item) => select.appendChild(new Option(item.name, String(item.id))));
        };

        fill('f-author', authors, 'All authors');
        fill('f-publisher', publishers, 'All publishers');
        fill('b-author', authors, '\u2014 select \u2014');
        fill('b-publisher', publishers, '\u2014 select \u2014');

        // Restore the current filter state now that the options exist.
        document.getElementById('f-author').value = this.state.authorId;
        document.getElementById('f-publisher').value = this.state.publisherId;
    },

    async load() {
        const rows = document.getElementById('rows');
        const alertEl = document.getElementById('list-alert');

        rows.innerHTML = '<tr><td colspan="8" class="text-center text-muted py-4">Loading\u2026</td></tr>';

        const res = await Api.get('/books', {
            q: this.state.q,
            author_id: this.state.authorId,
            publisher_id: this.state.publisherId,
            sort_by: this.state.sortBy,
            sort_dir: this.state.sortDir,
            page: this.state.page,
            per_page: this.state.perPage,
        });

        if (!res.ok) {
            rows.innerHTML = '<tr><td colspan="8" class="text-center text-danger py-4">Failed to load books.</td></tr>';
            UI.showAlert(alertEl, res.message || 'Failed to load books.');
            return;
        }

        UI.showAlert(alertEl, '');
        UI.pageInfo(document.getElementById('page-info'), res.meta);
        UI.renderPager(document.getElementById('pager'), res.meta, (page) => {
            this.state.page = page;
            this.syncUrl();
            this.load();
        });

        const books = res.data || [];

        if (!books.length) {
            rows.innerHTML = '<tr><td colspan="8" class="text-center text-muted py-4">No books found.</td></tr>';
            return;
        }

        rows.innerHTML = books.map((book) => this.row(book)).join('');

        rows.querySelectorAll('button[data-edit]').forEach((btn) => {
            btn.addEventListener('click', () => {
                this.openModal(books.find((b) => String(b.id) === btn.dataset.edit));
            });
        });
        rows.querySelectorAll('button[data-del]').forEach((btn) => {
            btn.addEventListener('click', () => {
                this.remove(books.find((b) => String(b.id) === btn.dataset.del));
            });
        });
    },

    row(book) {
        const price = book.price !== null && book.price !== undefined
            ? Number(book.price).toLocaleString('id-ID')
            : '\u2014';

        return '<tr>'
            + '<td class="text-muted">' + book.id + '</td>'
            + '<td class="fw-semibold">' + UI.esc(book.title) + '</td>'
            + '<td class="text-muted small">' + UI.esc(book.isbn) + '</td>'
            + '<td>' + UI.esc(book.author ? book.author.name : '\u2014') + '</td>'
            + '<td>' + UI.esc(book.publisher ? book.publisher.name : '\u2014') + '</td>'
            + '<td>' + (book.published_year ?? '\u2014') + '</td>'
            + '<td class="text-end">' + price + '</td>'
            + '<td class="text-end text-nowrap">'
            + '<button class="btn btn-sm btn-outline-secondary me-1" data-edit="' + book.id + '">Edit</button>'
            + '<button class="btn btn-sm btn-outline-danger" data-del="' + book.id + '">Delete</button>'
            + '</td></tr>';
    },

    openModal(book) {
        this.editingId = book ? book.id : null;

        const form = document.getElementById('book-form');
        UI.clearFieldErrors(form);
        UI.showAlert(document.getElementById('book-form-alert'), '');

        document.getElementById('book-modal-title').textContent = book ? 'Edit Book' : 'Add Book';
        document.getElementById('b-title').value = book ? book.title : '';
        document.getElementById('b-isbn').value = book ? book.isbn : '';
        document.getElementById('b-year').value = book && book.published_year ? book.published_year : '';
        document.getElementById('b-price').value = book && book.price !== null && book.price !== undefined ? book.price : '';
        document.getElementById('b-author').value = book ? String(book.author_id) : '';
        document.getElementById('b-publisher').value = book ? String(book.publisher_id) : '';
        document.getElementById('b-synopsis').value = book && book.synopsis ? book.synopsis : '';

        this.modal.show();
    },

    validate() {
        const errors = {};
        const maxYear = new Date().getFullYear() + 1;

        const title = document.getElementById('b-title').value.trim();
        const isbn = document.getElementById('b-isbn').value.trim();
        const year = document.getElementById('b-year').value;
        const price = document.getElementById('b-price').value;
        const authorId = document.getElementById('b-author').value;
        const publisherId = document.getElementById('b-publisher').value;

        if (!title) errors.title = 'Title is required.';
        if (!isbn) errors.isbn = 'ISBN is required.';
        if (year !== '' && (!Number.isInteger(Number(year)) || Number(year) < 1000 || Number(year) > maxYear)) {
            errors.published_year = 'Year must be between 1000 and ' + maxYear + '.';
        }
        if (price !== '' && (Number.isNaN(Number(price)) || Number(price) < 0)) {
            errors.price = 'Price must be zero or more.';
        }
        if (!authorId) errors.author_id = 'Author is required.';
        if (!publisherId) errors.publisher_id = 'Publisher is required.';

        return errors;
    },

    async submit() {
        const form = document.getElementById('book-form');
        const errors = this.validate();
        UI.setFieldErrors(form, errors);
        if (Object.keys(errors).length) return;

        const payload = {
            title: document.getElementById('b-title').value.trim(),
            isbn: document.getElementById('b-isbn').value.trim(),
            synopsis: document.getElementById('b-synopsis').value.trim() || null,
            published_year: document.getElementById('b-year').value === '' ? null : Number(document.getElementById('b-year').value),
            price: document.getElementById('b-price').value === '' ? null : Number(document.getElementById('b-price').value),
            author_id: Number(document.getElementById('b-author').value),
            publisher_id: Number(document.getElementById('b-publisher').value),
        };

        const res = this.editingId
            ? await Api.put('/books/' + this.editingId, payload)
            : await Api.post('/books', payload);

        if (!res.ok) {
            UI.showAlert(document.getElementById('book-form-alert'), res.message || 'Could not save the book.');
            UI.setFieldErrors(form, res.errors);
            return;
        }

        this.modal.hide();
        this.load();
    },

    async remove(book) {
        if (!window.confirm('Delete "' + book.title + '"?')) return;

        const res = await Api.del('/books/' + book.id);
        UI.showAlert(document.getElementById('list-alert'), res.ok ? '' : (res.message || 'Could not delete the book.'));
        if (res.ok) this.load();
    },
};

document.addEventListener('DOMContentLoaded', () => BooksPage.init());

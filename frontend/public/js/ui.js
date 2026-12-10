/**
 * Small shared UI helpers: escaping, alerts, field-level validation
 * feedback (Bootstrap style) and the pagination widget.
 */
const UI = {
    esc(value) {
        return String(value ?? '').replace(/[&<>"']/g, (c) => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
        }[c]));
    },

    /** Show (or hide, when message is falsy) a Bootstrap alert element. */
    showAlert(el, message) {
        if (!el) return;
        if (!message) {
            el.classList.add('d-none');
            el.textContent = '';
            return;
        }
        el.className = 'alert alert-danger';
        el.textContent = message;
    },

    clearFieldErrors(form) {
        form.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));
        form.querySelectorAll('.invalid-feedback').forEach((el) => {
            el.textContent = '';
        });
    },

    setFieldError(input, message) {
        input.classList.add('is-invalid');
        const feedback = input.parentElement.querySelector('.invalid-feedback');
        if (feedback) feedback.textContent = message;
    },

    /**
     * Apply an errors object ({ field: [messages] }) — the same shape the
     * backend returns on 422 — onto the form inputs by their name attribute.
     */
    setFieldErrors(form, errors) {
        this.clearFieldErrors(form);
        Object.entries(errors || {}).forEach(([field, messages]) => {
            const input = form.querySelector('[name="' + CSS.escape(field) + '"]');
            if (input) {
                this.setFieldError(input, Array.isArray(messages) ? messages[0] : String(messages));
            }
        });
    },

    /** Prev/numbered/next pagination buttons wired to go(page). */
    renderPager(navEl, meta, go) {
        navEl.innerHTML = '';
        if (!meta || !meta.total_pages) return;

        const ul = document.createElement('ul');
        ul.className = 'pagination pagination-sm mb-0';

        const addItem = (label, page, { disabled = false, active = false } = {}) => {
            const li = document.createElement('li');
            li.className = 'page-item' + (disabled ? ' disabled' : '') + (active ? ' active' : '');
            const a = document.createElement('button');
            a.type = 'button';
            a.className = 'page-link';
            a.textContent = label;
            if (!disabled && !active) a.addEventListener('click', () => go(page));
            li.appendChild(a);
            ul.appendChild(li);
        };

        addItem('\u2039', meta.current_page - 1, { disabled: meta.current_page <= 1 });

        // Window of at most 5 page numbers around the current one.
        let end = Math.min(meta.total_pages, Math.max(1, meta.current_page - 2) + 4);
        let start = Math.max(1, end - 4);
        for (let p = start; p <= end; p++) {
            addItem(String(p), p, { active: p === meta.current_page });
        }

        addItem('\u203a', meta.current_page + 1, { disabled: meta.current_page >= meta.total_pages });

        navEl.appendChild(ul);
    },

    pageInfo(el, meta) {
        if (!el) return;
        if (!meta) {
            el.textContent = '';
            return;
        }
        const from = meta.total === 0 ? 0 : (meta.current_page - 1) * meta.per_page + 1;
        const to = Math.min(meta.current_page * meta.per_page, meta.total);
        el.textContent = `Showing ${from}\u2013${to} of ${meta.total} (page ${meta.current_page}/${meta.total_pages})`;
    },
};

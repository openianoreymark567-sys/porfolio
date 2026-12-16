// ============================================
// Portfolio Studio — dashboard helpers
// ============================================

(function () {
    'use strict';

    const APP = window.APP || {};
    const CSRF = APP.csrf || (document.querySelector('meta[name="csrf-token"]') || {}).content || '';

    // ------------------------------------------------------------------
    // CSRF: every same-origin fetch / XHR / POST form carries the token
    // ------------------------------------------------------------------
    const nativeFetch = window.fetch.bind(window);
    window.fetch = function (input, init) {
        init = init || {};
        try {
            const url = new URL(typeof input === 'string' ? input : input.url, window.location.href);
            if (url.origin === window.location.origin) {
                const headers = new Headers(init.headers || (typeof input !== 'string' ? input.headers : undefined) || {});
                if (!headers.has('X-CSRF-Token')) headers.set('X-CSRF-Token', CSRF);
                headers.set('X-Requested-With', 'XMLHttpRequest');
                init.headers = headers;
                init.credentials = init.credentials || 'same-origin';
            }
        } catch (e) { /* leave request untouched */ }
        return nativeFetch(input, init).then(function (res) {
            if (res.status === 401) showToast('Your session expired. Please sign in again.', 'error');
            if (res.status === 419) showToast('Security token expired. Reload the page and try again.', 'error');
            return res;
        });
    };

    const nativeOpen = XMLHttpRequest.prototype.open;
    const nativeSend = XMLHttpRequest.prototype.send;
    XMLHttpRequest.prototype.open = function (method, url) {
        try { this._sameOrigin = new URL(url, window.location.href).origin === window.location.origin; } catch (e) { this._sameOrigin = false; }
        return nativeOpen.apply(this, arguments);
    };
    XMLHttpRequest.prototype.send = function () {
        if (this._sameOrigin) {
            try {
                this.setRequestHeader('X-CSRF-Token', CSRF);
                this.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            } catch (e) { /* headers already sent */ }
        }
        return nativeSend.apply(this, arguments);
    };

    function ensureCsrf(form) {
        if ((form.getAttribute('method') || 'get').toLowerCase() !== 'post') return;
        if (form.querySelector('input[name="csrf_token"]')) return;
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'csrf_token';
        input.value = CSRF;
        form.appendChild(input);
    }
    window.ensureCsrf = ensureCsrf;

    // FormData built from a form already includes the hidden token; FormData built
    // by hand gets it from the X-CSRF-Token header above.

    // ------------------------------------------------------------------
    // Submit handling: confirmation, CSRF, double-submit protection
    // ------------------------------------------------------------------
    document.addEventListener('submit', async function (e) {
        const form = e.target;
        if (!(form instanceof HTMLFormElement)) return;
        ensureCsrf(form);

        if (form.dataset.confirm && !form._confirmed) {
            e.preventDefault();
            const isDelete = !!form.querySelector('input[name="action"][value="delete"]');
            const ok = await confirmDialog(form.dataset.confirm, {
                confirmLabel: form.dataset.confirmLabel || (isDelete ? 'Delete' : 'Confirm'),
                tone: form.dataset.confirmTone || (isDelete ? 'danger' : 'primary'),
            });
            if (ok) {
                form._confirmed = true;
                setBusy(form);
                HTMLFormElement.prototype.submit.call(form);
            }
            return;
        }
        if (!e.defaultPrevented) setBusy(form, e.submitter, e);
    }, true);

    function setBusy(form, submitter, ev) {
        const btn = submitter || form.querySelector('button[type="submit"], button:not([type])');
        if (!btn || btn.dataset.busy) return;
        // Keep the clicked button's name/value in the submission
        if (btn.name && !form.querySelector('input[type="hidden"][name="' + btn.name + '"]')) {
            const hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = btn.name;
            hidden.value = btn.value;
            form.appendChild(hidden);
        }
        btn.dataset.busy = '1';
        btn.dataset.originalHtml = btn.innerHTML;
        const width = btn.offsetWidth;
        setTimeout(function () {
            // A page-level handler may have cancelled this submit (e.g. uploads still running)
            if (ev && ev.defaultPrevented) { delete btn.dataset.busy; return; }
            btn.disabled = true;
            if (width > 60) {
                btn.style.minWidth = width + 'px';
                btn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i>';
            }
        }, 0);
    }
    // Restore buttons when the page is shown from the back/forward cache
    window.addEventListener('pageshow', function () {
        document.querySelectorAll('[data-busy]').forEach(function (btn) {
            btn.disabled = false;
            btn.innerHTML = btn.dataset.originalHtml || btn.innerHTML;
            delete btn.dataset.busy;
        });
    });

    // ------------------------------------------------------------------
    // Styled confirm dialog (returns a Promise<boolean>)
    // ------------------------------------------------------------------
    window.confirmDialog = function (message, opts) {
        opts = opts || {};
        return new Promise(function (resolve) {
            const tone = opts.tone || 'danger';
            const overlay = document.createElement('div');
            overlay.className = 'confirm-overlay';
            overlay.setAttribute('role', 'alertdialog');
            overlay.setAttribute('aria-modal', 'true');
            overlay.innerHTML =
                '<div class="confirm-card">' +
                    '<div class="confirm-icon confirm-icon--' + tone + '"><i class="fas ' + (tone === 'danger' ? 'fa-trash-can' : 'fa-circle-question') + '"></i></div>' +
                    '<h3 class="confirm-title">' + escapeHtml(opts.title || (tone === 'danger' ? 'Are you sure?' : 'Please confirm')) + '</h3>' +
                    '<p class="confirm-text">' + escapeHtml(message || '') + (tone === 'danger' ? '<br><span class="confirm-hint">This cannot be undone.</span>' : '') + '</p>' +
                    '<div class="confirm-actions">' +
                        '<button type="button" class="btn-ghost" data-act="cancel">Cancel</button>' +
                        '<button type="button" class="' + (tone === 'danger' ? 'btn-danger' : 'btn-primary') + '" data-act="ok">' + escapeHtml(opts.confirmLabel || 'Confirm') + '</button>' +
                    '</div>' +
                '</div>';
            document.body.appendChild(overlay);
            requestAnimationFrame(function () { overlay.classList.add('is-open'); });
            const okBtn = overlay.querySelector('[data-act="ok"]');
            okBtn.focus();

            function close(result) {
                overlay.classList.remove('is-open');
                document.removeEventListener('keydown', onKey, true);
                setTimeout(function () { overlay.remove(); }, 200);
                resolve(result);
            }
            function onKey(ev) {
                if (ev.key === 'Escape') { ev.stopPropagation(); close(false); }
                if (ev.key === 'Enter') {
                    ev.preventDefault();
                    const focused = document.activeElement && document.activeElement.dataset ? document.activeElement.dataset.act : null;
                    close(focused ? focused === 'ok' : true);
                }
            }
            document.addEventListener('keydown', onKey, true);
            overlay.addEventListener('click', function (ev) {
                if (ev.target === overlay) close(false);
                const act = ev.target.closest('[data-act]');
                if (act) close(act.dataset.act === 'ok');
            });
        });
    };

    // Backwards compatible helper used by older markup
    window.confirmDelete = function (form) {
        confirmDialog('Delete this item?', { confirmLabel: 'Delete' }).then(function (ok) {
            if (ok) { ensureCsrf(form); HTMLFormElement.prototype.submit.call(form); }
        });
    };

    // ------------------------------------------------------------------
    // Modals
    // ------------------------------------------------------------------
    let lastFocused = null;

    window.openModal = function (id) {
        const modal = document.getElementById(id);
        if (!modal) return;
        lastFocused = document.activeElement;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        modal.setAttribute('role', 'dialog');
        modal.setAttribute('aria-modal', 'true');
        document.body.classList.add('modal-open');
        modal.style.opacity = '0';
        requestAnimationFrame(function () {
            modal.style.transition = 'opacity 0.2s ease';
            modal.style.opacity = '1';
        });
        const content = modal.querySelector('.bg-dark-800');
        if (content) {
            content.classList.remove('modal-exit');
            content.classList.add('modal-enter');
        }
        const firstInput = modal.querySelector('input:not([type="hidden"]):not([disabled]), textarea, select');
        if (firstInput) setTimeout(function () { firstInput.focus(); }, 150);
    };

    window.closeModal = function (id) {
        const modal = typeof id === 'string' ? document.getElementById(id) : id;
        if (!modal || modal.classList.contains('hidden')) return;
        const content = modal.querySelector('.bg-dark-800');
        if (content) {
            content.classList.remove('modal-enter');
            content.classList.add('modal-exit');
        }
        modal.style.transition = 'opacity 0.2s ease';
        modal.style.opacity = '0';
        setTimeout(function () {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            modal.style.transition = '';
            modal.style.opacity = '';
            if (content) content.classList.remove('modal-exit');
            if (!document.querySelector('[id$="Modal"].flex')) document.body.classList.remove('modal-open');
            if (lastFocused && lastFocused.focus) lastFocused.focus();
        }, 200);
    };

    function openModals() {
        return Array.from(document.querySelectorAll('.fixed.inset-0.flex[id]')).filter(function (m) {
            return !m.classList.contains('hidden') && m.id !== 'sidebarBackdrop';
        });
    }

    // Click on the dimmed backdrop closes the modal
    document.addEventListener('mousedown', function (e) {
        const el = e.target;
        if (el.id && el.classList.contains('fixed') && el.classList.contains('inset-0') && el.classList.contains('flex')) {
            el._downOnBackdrop = true;
        }
    });
    document.addEventListener('click', function (e) {
        const el = e.target;
        if (el._downOnBackdrop) {
            el._downOnBackdrop = false;
            closeModal(el);
        }
    });

    // ------------------------------------------------------------------
    // Sidebar (mobile)
    // ------------------------------------------------------------------
    window.toggleSidebar = function (force) {
        const open = typeof force === 'boolean' ? force : !document.body.classList.contains('sidebar-open');
        document.body.classList.toggle('sidebar-open', open);
    };

    // ------------------------------------------------------------------
    // Table search that cooperates with the per-page pagination
    // ------------------------------------------------------------------
    window.filterTable = function (tableId, searchTerm) {
        const table = document.getElementById(tableId);
        if (!table) return;
        const term = (searchTerm || '').trim().toLowerCase();
        const rows = Array.from(table.querySelectorAll('tbody tr:not(.no-results-row)'));
        const container = table.closest('.rounded-xl, .rounded-2xl') || table.parentElement;
        const pager = container ? container.querySelector(':scope > .border-t') : null;

        let visible = 0;
        rows.forEach(function (row) {
            const match = !term || row.textContent.toLowerCase().includes(term);
            row.style.display = match ? '' : 'none';
            if (match) visible++;
        });

        if (!term) {
            // Restore the current page of the paginated view
            const typeClass = rows[0] && Array.from(rows[0].classList).find(function (c) { return /-row$/.test(c) && c !== 'table-row-animate'; });
            // tableConfig is a top-level const in each page script (not a window property)
            const cfg = (typeof tableConfig !== 'undefined') ? tableConfig : null; // eslint-disable-line no-undef
            if (typeClass && typeof window.paginateTable === 'function' && cfg) {
                const type = typeClass.replace(/-row$/, '');
                if (cfg[type]) window.paginateTable(type, 0);
            }
        }
        if (pager) pager.style.display = term ? 'none' : '';

        let empty = table.querySelector('.no-results-row');
        if (term && visible === 0) {
            if (!empty) {
                empty = document.createElement('tr');
                empty.className = 'no-results-row';
                const cols = table.querySelectorAll('thead th').length || 1;
                empty.innerHTML = '<td colspan="' + cols + '" class="px-4 py-10 text-center text-sm text-gray-500"><i class="fas fa-magnifying-glass mb-2 block text-lg opacity-60"></i>No matches for “<span></span>”</td>';
                table.querySelector('tbody').appendChild(empty);
            }
            empty.querySelector('span').textContent = searchTerm;
            empty.style.display = '';
        } else if (empty) {
            empty.style.display = 'none';
        }
    };

    // ------------------------------------------------------------------
    // Toasts
    // ------------------------------------------------------------------
    window.showToast = function (message, type) {
        type = type || 'success';
        let stack = document.getElementById('toastStack');
        if (!stack) {
            stack = document.createElement('div');
            stack.id = 'toastStack';
            stack.className = 'toast-stack';
            stack.setAttribute('aria-live', 'polite');
            document.body.appendChild(stack);
        }
        const icons = { success: 'fa-circle-check', error: 'fa-circle-exclamation', info: 'fa-circle-info', warning: 'fa-triangle-exclamation' };
        const toast = document.createElement('div');
        toast.className = 'app-toast app-toast--' + type;
        toast.setAttribute('role', type === 'error' ? 'alert' : 'status');
        toast.innerHTML = '<i class="fas ' + (icons[type] || icons.info) + '"></i><span>' + escapeHtml(message) + '</span><button type="button" aria-label="Dismiss"><i class="fas fa-xmark"></i></button>';
        stack.appendChild(toast);
        requestAnimationFrame(function () { toast.classList.add('is-in'); });
        const remove = function () {
            toast.classList.remove('is-in');
            setTimeout(function () { toast.remove(); }, 250);
        };
        toast.querySelector('button').addEventListener('click', remove);
        setTimeout(remove, type === 'error' ? 7000 : 3500);
    };

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text == null ? '' : String(text);
        return div.innerHTML;
    }
    window.escapeHtml = window.escapeHtml || escapeHtml;

    window.formatDate = function (dateStr) {
        if (!dateStr) return '';
        const date = new Date(dateStr);
        return date.toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' });
    };

    // ------------------------------------------------------------------
    // Keyboard shortcuts
    // ------------------------------------------------------------------
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            const modals = openModals();
            if (modals.length) { closeModal(modals[modals.length - 1]); return; }
            if (document.body.classList.contains('sidebar-open')) toggleSidebar(false);
        }
        const typing = /^(INPUT|TEXTAREA|SELECT)$/.test(document.activeElement.tagName) || document.activeElement.isContentEditable;
        if (((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') || (e.key === '/' && !typing)) {
            const search = document.querySelector('#searchInput, .search-input');
            if (search) { e.preventDefault(); search.focus(); search.select(); }
        }
    });

    // ------------------------------------------------------------------
    // Stat counters on the overview page
    // ------------------------------------------------------------------
    function animateStatCounters() {
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        document.querySelectorAll('[data-count]').forEach(function (el) {
            const target = parseInt(el.dataset.count, 10);
            if (isNaN(target) || target === 0) return;
            const start = performance.now();
            const duration = 900;
            (function tick(now) {
                const p = Math.min((now - start) / duration, 1);
                el.textContent = Math.round((1 - Math.pow(1 - p, 3)) * target);
                if (p < 1) requestAnimationFrame(tick);
            })(start);
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('form').forEach(ensureCsrf);
        document.querySelectorAll('#searchInput, .search-input').forEach(function (el) {
            if (!el.getAttribute('aria-label')) el.setAttribute('aria-label', el.placeholder || 'Search');
            if (!el.title) el.title = 'Shortcut: /';
        });
        // Close the mobile sidebar when navigating
        document.querySelectorAll('#sidebar a').forEach(function (a) {
            a.addEventListener('click', function () { toggleSidebar(false); });
        });
        animateStatCounters();

        // Deep link from the overview's quick actions: ?new=1 opens the "add" form
        const params = new URLSearchParams(window.location.search);
        if (params.has('new') && document.getElementById('createModal')) {
            openModal('createModal');
            params.delete('new');
            window.history.replaceState({}, '', window.location.pathname + (params.toString() ? '?' + params : ''));
        }
    });
})();

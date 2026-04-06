/**
 * ╔══════════════════════════════════════════════════════════════╗
 * ║  dashboard.js  —  Dashboard Logic                           ║
 * ║  Handles: auth guard · summary · records · users · modals   ║
 * ╚══════════════════════════════════════════════════════════════╝
 *
 * Architecture:
 *   AuthGuard       — token validation & role extraction
 *   ApiService      — central fetch wrapper (auth headers, errors)
 *   DomService      — safe DOM helpers (esc, setText, show/hide…)
 *   ToastService    — non-blocking user notifications
 *   ValidationService — client-side form validation
 *   DashboardService  — summary cards & category breakdown
 *   RecordService   — financial records CRUD
 *   UserService     — admin user management CRUD
 *   NavService      — sidebar navigation & view switching
 *   ModalService    — open/close modal overlays
 *
 * Integrates with dashboard.blade.php — element IDs are documented
 * on each function that touches the DOM.
 */

'use strict';

/* ════════════════════════════════════════════════════════════════
   § 1 — CONSTANTS
   ════════════════════════════════════════════════════════════════ */

const DASH_CONFIG = {
    TOKEN_KEY:    'fd_token',
    USER_KEY:     'fd_user',
    LOGIN_URL:    '/',
    API_BASE:     '/api',
};

const ROLES = { ADMIN: 'admin', ANALYST: 'analyst', VIEWER: 'viewer' };


/* ════════════════════════════════════════════════════════════════
   § 2 — AUTH GUARD  (runs before any other code)
   Validates token existence + user object integrity.
   Redirects to login if session is missing or malformed.
   ════════════════════════════════════════════════════════════════ */

const AuthGuard = (() => {

    const token = localStorage.getItem(DASH_CONFIG.TOKEN_KEY);
    const user  = _parseUser();

    // Hard redirect — prevents accessing dashboard via URL bar
    if (!token || !user || !user.role) {
        window.location.replace(DASH_CONFIG.LOGIN_URL);
        // Throw to stop the rest of the script from executing
        throw new Error('UNAUTHENTICATED');
    }

    function _parseUser() {
        try {
            const raw = localStorage.getItem(DASH_CONFIG.USER_KEY);
            if (!raw) return null;
            const u = JSON.parse(raw);
            if (!u || !u.id || !u.role) return null;
            return u;
        } catch { return null; }
    }

    return { token, user };
})();

// Convenient top-level references used throughout the file
const SESSION_TOKEN = AuthGuard.token;
const SESSION_USER  = AuthGuard.user;
const USER_ROLE     = SESSION_USER.role;


/* ════════════════════════════════════════════════════════════════
   § 3 — API SERVICE
   Central fetch wrapper. All API calls go through here.
   ════════════════════════════════════════════════════════════════ */

const ApiService = {

    /**
     * Perform an authenticated API request.
     *
     * @param {string} path       - e.g. '/financial-records'
     * @param {string} method     - GET | POST | PUT | DELETE
     * @param {object|null} body  - request payload (JSON)
     * @returns {Promise<any>}    - parsed JSON response
     * @throws {Error}            - on network error or non-OK HTTP status
     */
    async request(path, method = 'GET', body = null) {
        const options = {
            method,
            headers: {
                'Content-Type':  'application/json',
                // Token attached to every protected request
                'Authorization': 'Bearer ' + SESSION_TOKEN,
            },
        };

        if (body) options.body = JSON.stringify(body);

        let res;
        try {
            res = await fetch(DASH_CONFIG.API_BASE + path, options);
        } catch (networkErr) {
            throw new Error('Network error — please check your connection.');
        }

        // Expired or invalid token → clear session and redirect
        if (res.status === 401) {
            localStorage.removeItem(DASH_CONFIG.TOKEN_KEY);
            localStorage.removeItem(DASH_CONFIG.USER_KEY);
            window.location.replace(DASH_CONFIG.LOGIN_URL);
            return null;    // unreachable but satisfies return type
        }

        // Forbidden — user lacks permission
        if (res.status === 403) {
            throw new Error('You do not have permission to perform this action.');
        }

        // Server / validation errors
        if (!res.ok) {
            let msg = `Request failed (${res.status})`;
            try {
                const errData = await res.json();
                msg = errData.message || msg;
            } catch { /* ignore JSON parse failure */ }
            throw new Error(msg);
        }

        // 204 No Content — no body to parse
        if (res.status === 204) return null;

        return res.json();
    },

    // Convenience shorthands
    get(path)             { return this.request(path, 'GET'); },
    post(path, body)      { return this.request(path, 'POST',   body); },
    put(path, body)       { return this.request(path, 'PUT',    body); },
    patch(path, body)     { return this.request(path, 'PATCH',  body); },
    delete(path)          { return this.request(path, 'DELETE'); },
};


/* ════════════════════════════════════════════════════════════════
   § 4 — DOM SERVICE
   Safe DOM manipulation — XSS-free.
   ════════════════════════════════════════════════════════════════ */

const DomService = {

    /**
     * Escape a value for safe injection into innerHTML.
     * This is the ONLY approved way to insert server data into HTML strings.
     */
    esc(str) {
        const d = document.createElement('div');
        d.textContent = String(str ?? '');
        return d.innerHTML;
    },

    /** Set an element's text content safely. */
    setText(id, value) {
        const el = document.getElementById(id);
        if (el) el.textContent = value;
    },

    /** Show an element (restore default display). */
    show(id) {
        const el = document.getElementById(id);
        if (el) el.style.display = '';
    },

    /** Hide an element. */
    hide(id) {
        const el = document.getElementById(id);
        if (el) el.style.display = 'none';
    },

    /** Get trimmed input value by ID. */
    val(id) {
        const el = document.getElementById(id);
        return el ? el.value.trim() : '';
    },

    /** Get raw input value (use for passwords). */
    rawVal(id) {
        const el = document.getElementById(id);
        return el ? el.value : '';
    },

    /** Set an input/select value by ID. */
    setVal(id, value) {
        const el = document.getElementById(id);
        if (el) el.value = value ?? '';
    },

    /** Set innerHTML of an element — only accepts pre-escaped strings. */
    setHTML(id, html) {
        const el = document.getElementById(id);
        if (el) el.innerHTML = html;
    },

    /** Format a number as EGP currency. */
    formatCurrency(amount) {
        return Number(amount || 0).toLocaleString('en-EG', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        }) + ' EGP';
    },

    /** Show/hide the full-page loading spinner. */
    setGlobalLoading(state) {
        const el = document.getElementById('pageSpinner');
        if (el) el.style.display = state ? 'flex' : 'none';
    },

    /** Build an empty-state table row. */
    emptyRow(colspan, msg) {
        return `<tr><td colspan="${colspan}"
            style="text-align:center;padding:2.5rem;color:var(--text-dim);">
            ${this.esc(msg)}
        </td></tr>`;
    },

    /** Replace a <thead> with new column headers. */
    setTableHead(id, cols) {
        const el = document.getElementById(id);
        if (!el) return;
        el.innerHTML = '<tr>' + cols.map(c => `<th>${this.esc(c)}</th>`).join('') + '</tr>';
    },
};


/* ════════════════════════════════════════════════════════════════
   § 5 — TOAST SERVICE
   Non-blocking notification toasts in the top-right corner.
   Matches: #toastContainer in dashboard.blade.php
   ════════════════════════════════════════════════════════════════ */

const ToastService = {

    _icons: { success: '✓', error: '✕', info: 'ℹ' },

    /**
     * Show a toast notification.
     * @param {string} message
     * @param {'success'|'error'|'info'} type
     */
    show(message, type = 'success') {
        const container = document.getElementById('toastContainer');
        if (!container) return;

        const toast = document.createElement('div');
        toast.className = `toast ${type}`;
        toast.innerHTML = `
            <span class="toast-icon">${this._icons[type] || '•'}</span>
            <span>${DomService.esc(message)}</span>
        `;
        container.appendChild(toast);

        // Fade out and remove after 3.5s
        setTimeout(() => {
            toast.style.opacity   = '0';
            toast.style.transform = 'translateX(1rem)';
            toast.style.transition = 'all .25s ease';
            setTimeout(() => toast.remove(), 280);
        }, 3500);
    },

    success(msg) { this.show(msg, 'success'); },
    error(msg)   { this.show(msg, 'error');   },
    info(msg)    { this.show(msg, 'info');    },
};


/* ════════════════════════════════════════════════════════════════
   § 6 — MODAL SERVICE
   Controls the two modal overlays in dashboard.blade.php:
     #recordModal — add/edit financial records
     #userModal   — add/edit users (admin only)
   ════════════════════════════════════════════════════════════════ */

const ModalService = {

    open(id) {
        const el = document.getElementById(id);
        if (el) el.classList.add('open');
    },

    close(id) {
        const el = document.getElementById(id);
        if (el) el.classList.remove('open');
    },

    /** Close any open modal when user clicks the overlay background. */
    initOverlayClose() {
        document.addEventListener('click', e => {
            if (e.target.classList.contains('modal-overlay')) {
                e.target.classList.remove('open');
            }
        });
    },
};


/* ════════════════════════════════════════════════════════════════
   § 7 — VALIDATION SERVICE  (dashboard forms)
   ════════════════════════════════════════════════════════════════ */

const ValidationService = {

    /** Validate the Add/Edit Record form. */
    record(amount, category, date) {
        if (!amount || !category || !date)
            return { valid: false, error: 'Amount, Category, and Date are required.' };
        if (isNaN(Number(amount)) || Number(amount) <= 0)
            return { valid: false, error: 'Amount must be a positive number.' };
        return { valid: true, error: '' };
    },

    /** Validate the Add/Edit User form. */
    user(name, email, password, isNew) {
        if (!name || !email)
            return { valid: false, error: 'Name and Email are required.' };
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email))
            return { valid: false, error: 'Please enter a valid email address.' };
        if (isNew && !password)
            return { valid: false, error: 'Password is required for new users.' };
        if (password && password.length < 6)
            return { valid: false, error: 'Password must be at least 6 characters.' };
        return { valid: true, error: '' };
    },
};


/* ════════════════════════════════════════════════════════════════
   § 8 — NAV SERVICE
   Controls sidebar active state, topbar title, filter bar,
   and which action buttons appear in the topbar.
   ════════════════════════════════════════════════════════════════ */

const NavService = {

    _currentView: 'records',

    /** Switch the active nav item and update the view accordingly. */
    switchTo(view) {
        this._currentView = view;

        // Update sidebar active states
        document.querySelectorAll('.nav-item').forEach(el => el.classList.remove('active'));
        const navEl = document.getElementById('nav-' + view);
        if (navEl) navEl.classList.add('active');

        const isRecords = (view === 'records');
        const isUsers   = (view === 'users');

        // Topbar title
        DomService.setText('topbarTitle', isRecords ? 'Dashboard' : 'All Users');

        // Section card title
        const sectionTitle = document.querySelector('.section-title');
        if (sectionTitle) sectionTitle.textContent = isRecords ? '📋 Transactions' : '👥 Users';

        // Topbar action buttons
        const showAddRecord = isRecords && USER_ROLE === ROLES.ADMIN;
        const showAddUser   = isUsers   && USER_ROLE === ROLES.ADMIN;

        const addRecordBtn = document.getElementById('addRecordBtn');
        const addUserBtn   = document.getElementById('addUserBtn');
        if (addRecordBtn) addRecordBtn.style.display = showAddRecord ? '' : 'none';
        if (addUserBtn)   addUserBtn.style.display   = showAddUser   ? '' : 'none';

        // Filter bar — only visible on records view
        const filterBar = document.getElementById('filterBar');
        if (filterBar) filterBar.style.display = isRecords ? '' : 'none';

        // Table header reset
        if (isRecords) {
            DomService.setTableHead('tableHead', ['Date','Category','Type','Amount','Actions']);
        } else {
            DomService.setTableHead('tableHead', ['ID','Name','Email','Role','Status','Actions']);
        }
    },

    get currentView() { return this._currentView; },
};


/* ════════════════════════════════════════════════════════════════
   § 9 — DASHBOARD SERVICE
   Fetches and renders: summary cards + category breakdown.
   Targets: #totalIncome #totalExpense #netBalance
            #categoriesListAnalyst #categoriesListAdmin
            #insightsSection #adminInsightsSection
   ════════════════════════════════════════════════════════════════ */

const DashboardService = {

    async loadSummary() {
        const data = await ApiService.get('/dashboard/summary');
        if (!data) return;

        // ── Summary cards ──────────────────────────────────────
        DomService.setText('totalIncome',  DomService.formatCurrency(data.total_income));
        DomService.setText('totalExpense', DomService.formatCurrency(data.total_expense));
        DomService.setText('netBalance',   DomService.formatCurrency(data.net_balance));

        // Color net balance green/red
        const balEl = document.getElementById('netBalance');
        if (balEl) {
            balEl.style.color = Number(data.net_balance) >= 0
                ? 'var(--income)'
                : 'var(--expense)';
        }

        // ── Category breakdown ─────────────────────────────────
        const breakdown = data.category_breakdown || [];

        if (USER_ROLE === ROLES.ANALYST && breakdown.length) {
            this._renderCategories('categoriesListAnalyst', breakdown);
        }
        if (USER_ROLE === ROLES.ADMIN && breakdown.length) {
            this._renderCategories('categoriesListAdmin', breakdown);
        }
    },

    /** Render category breakdown grid. */
    _renderCategories(containerId, breakdown) {
        const { esc, formatCurrency } = DomService;
        const html = breakdown.map(c => `
            <div class="category-item">
                <span class="category-name">${esc(c.category)}</span>
                <span class="category-amount">${formatCurrency(c.total)}</span>
            </div>
        `).join('');
        DomService.setHTML(containerId, html || '<p style="color:var(--text-dim)">No data.</p>');
    },
};


/* ════════════════════════════════════════════════════════════════
   § 10 — RECORD SERVICE
   Financial records: index · store · update · destroy.
   Targets: #recordsTableBody #recordModal #recordModalTitle
            #recordAmount #recordType #recordCategory
            #recordDate #recordDescription
   ════════════════════════════════════════════════════════════════ */

const RecordService = {

    _editId: null,   // null = adding new, number = editing existing

    /** Build query string from active filter inputs. */
    _buildQuery() {
        const p = new URLSearchParams();
        const type      = DomService.val('typeFilter');
        const category  = DomService.val('searchFilter');
        const startDate = DomService.val('startDate');
        const endDate   = DomService.val('endDate');

        if (type)      p.set('type',       type);
        if (category)  p.set('category',   category);
        if (startDate) p.set('start_date', startDate);
        if (endDate)   p.set('end_date',   endDate);

        const qs = p.toString();
        return qs ? '?' + qs : '';
    },

    /** Fetch records from API and render the table. */
    async load() {
        NavService.switchTo('records');

        const data = await ApiService.get('/financial-records' + this._buildQuery());
        if (!data) return;

        const records = Array.isArray(data) ? data : (data.data || []);
        this._render(records);
        DomService.show('recordsContent');
    },

    /** Render the records tbody. */
    _render(records) {
        if (!records.length) {
            DomService.setHTML('recordsTableBody', DomService.emptyRow(5, 'No transactions found.'));
            return;
        }

        const { esc, formatCurrency } = DomService;
        const isAdmin = USER_ROLE === ROLES.ADMIN;

        const rows = records.map(r => {
            const typeClass = r.type === 'income' ? 'income' : 'expense';
            const amtColor  = r.type === 'income' ? 'var(--income)' : 'var(--expense)';
            const id        = Number(r.id);

            const actions = isAdmin ? `
                <div class="btn-actions">
                    <button class="btn-action btn-edit"
                            onclick="RecordService.openEdit(${id})">Edit</button>
                    <button class="btn-action btn-delete"
                            onclick="RecordService.destroy(${id})">Delete</button>
                </div>` : '';

            return `<tr>
                <td class="td-muted">${esc(r.date)}</td>
                <td>${esc(r.category)}</td>
                <td><span class="badge badge-${esc(typeClass)}">${esc(r.type)}</span></td>
                <td class="td-amount" style="color:${amtColor}">${formatCurrency(r.amount)}</td>
                <td>${actions}</td>
            </tr>`;
        }).join('');

        DomService.setHTML('recordsTableBody', rows);
    },

    /** Open the Add Record modal. */
    openAdd() {
        this._editId = null;
        DomService.setText('recordModalTitle', 'Add Transaction');
        this._clearForm();
        ModalService.open('recordModal');
    },

    /** Load record data and open the Edit modal. */
    async openEdit(id) {
        this._editId = id;
        DomService.setText('recordModalTitle', 'Edit Transaction');

        try {
            // No single-record endpoint — fetch all and find by id
            const data    = await ApiService.get('/financial-records');
            const records = Array.isArray(data) ? data : (data.data || []);
            const r       = records.find(x => Number(x.id) === id);

            if (!r) { ToastService.error('Record not found.'); return; }

            DomService.setVal('recordAmount',      r.amount);
            DomService.setVal('recordType',        r.type);
            DomService.setVal('recordCategory',    r.category);
            DomService.setVal('recordDate',        r.date);
            DomService.setVal('recordDescription', r.description || '');

            ModalService.open('recordModal');
        } catch (err) {
            ToastService.error(err.message || 'Failed to load record.');
        }
    },

    /** Save record (create or update). */
    async save() {
        const amount      = DomService.val('recordAmount');
        const type        = DomService.val('recordType');
        const category    = DomService.val('recordCategory');
        const date        = DomService.val('recordDate');
        const description = DomService.val('recordDescription');

        const check = ValidationService.record(amount, category, date);
        if (!check.valid) { ToastService.error(check.error); return; }

        const isEdit = this._editId !== null;
        const url    = isEdit ? `/financial-records/${this._editId}` : '/financial-records';
        const method = isEdit ? 'put' : 'post';

        try {
            await ApiService[method](url, { amount, type, category, date, description });
            ToastService.success(isEdit ? 'Record updated.' : 'Record added.');
            ModalService.close('recordModal');
            // Refresh both records and summary cards
            await Promise.all([this.load(), DashboardService.loadSummary()]);
        } catch (err) {
            ToastService.error(err.message || 'Failed to save record.');
        }
    },

    /** Delete a record after confirmation. */
    async destroy(id) {
        if (!confirm('Delete this record? This cannot be undone.')) return;

        try {
            await ApiService.delete('/financial-records/' + id);
            ToastService.success('Record deleted.');
            await Promise.all([this.load(), DashboardService.loadSummary()]);
        } catch (err) {
            ToastService.error(err.message || 'Failed to delete record.');
        }
    },

    _clearForm() {
        ['recordAmount', 'recordCategory', 'recordDate', 'recordDescription']
            .forEach(id => DomService.setVal(id, ''));
        DomService.setVal('recordType', 'income');
    },
};

// Expose on window so onclick attributes in blade can reach it
window.RecordService = RecordService;


/* ════════════════════════════════════════════════════════════════
   § 11 — USER SERVICE  (Admin only)
   Full CRUD + toggle status for user management.

   API endpoints used:
     GET    /api/admin/users           → index
     POST   /api/admin/users           → store
     PUT    /api/admin/users/{id}      → update
     DELETE /api/admin/users/{id}      → destroy
     PATCH  /api/admin/users/{id}/toggle → toggle is_active

   Blade targets:
     #recordsTableBody  — users table rows
     #userModal         — add/edit modal overlay
     #userModalTitle    — modal heading text
     #userName          — name input
     #userEmail         — email input
     #userPassword      — password input
     #userPasswordGroup — password field wrapper (hidden on edit)
     #userRole          — role select
     #userActive        — status select
   ════════════════════════════════════════════════════════════════ */

const UserService = {

    _editId:     null,   // null = adding, number = editing
    _usersCache: [],     // in-memory cache — avoids extra GET on edit

    // ── LOAD & RENDER ─────────────────────────────────────────

    /** Fetch all users from the API and render the table. */
    async load() {
        NavService.switchTo('users');
        DomService.setHTML('recordsTableBody',
            `<tr><td colspan="6" style="text-align:center;padding:2rem;">
                <div class="spinner" style="margin:0 auto;width:24px;height:24px;"></div>
             </td></tr>`
        );

        try {
            const users = await ApiService.get('/admin/users');
            if (!users) return;

            this._usersCache = users;
            this._render(users);
            DomService.show('recordsContent');
        } catch (err) {
            ToastService.error(err.message || 'Failed to load users.');
            DomService.setHTML('recordsTableBody', DomService.emptyRow(6, 'Failed to load users.'));
        }
    },

    /**
     * Render users into the shared tbody.
     * Every value goes through DomService.esc() — no XSS.
     */
    _render(users) {
        if (!users.length) {
            DomService.setHTML('recordsTableBody', DomService.emptyRow(6, 'No users found.'));
            return;
        }

        const { esc } = DomService;

        const rows = users.map(u => {
            const id = Number(u.id);

            // Status badge — purely decorative, value comes from server
            const statusBadge = u.is_active
                ? '<span class="badge badge-active">Active</span>'
                : '<span class="badge badge-blocked">Blocked</span>';

            // Toggle button label — opposite of current state
            const toggleLabel = u.is_active ? 'Block' : 'Activate';
            const toggleClass = u.is_active ? 'btn-delete' : 'btn-toggle';

            return `<tr>
                <td class="td-muted">${esc(String(u.id))}</td>
                <td>
                    <div style="display:flex;align-items:center;gap:.5rem;">
                        <div style="
                            width:28px;height:28px;border-radius:50%;
                            background:var(--red-glow);border:1.5px solid var(--red);
                            display:flex;align-items:center;justify-content:center;
                            font-size:.7rem;font-weight:700;color:var(--red);flex-shrink:0;">
                            ${esc((u.name || 'U').charAt(0).toUpperCase())}
                        </div>
                        ${esc(u.name)}
                    </div>
                </td>
                <td class="td-muted">${esc(u.email)}</td>
                <td><span class="badge badge-${esc(u.role)}">${esc(u.role)}</span></td>
                <td>${statusBadge}</td>
                <td>
                    <div class="btn-actions">
                        <button class="btn-action btn-edit"
                                onclick="UserService.openEdit(${id})"
                                title="Edit user">
                            ✏️ Edit
                        </button>
                        <button class="btn-action ${toggleClass}"
                                onclick="UserService.toggle(${id})"
                                title="${toggleLabel} user">
                            ${u.is_active ? '🚫' : '✅'} ${toggleLabel}
                        </button>
                        <button class="btn-action btn-delete"
                                onclick="UserService.destroy(${id})"
                                title="Delete user">
                            🗑️ Delete
                        </button>
                    </div>
                </td>
            </tr>`;
        }).join('');

        DomService.setHTML('recordsTableBody', rows);
    },


    // ── ADD ───────────────────────────────────────────────────

    /** Open the modal in "Add User" mode. */
    openAdd() {
        this._editId = null;
        DomService.setText('userModalTitle', '➕ Add User');
        this._clearForm();

        // Password is mandatory for new users — show the field
        DomService.show('userPasswordGroup');
        this._setPasswordRequired(true);

        ModalService.open('userModal');
        document.getElementById('userName')?.focus();
    },


    // ── EDIT ──────────────────────────────────────────────────

    /**
     * Open the modal in "Edit User" mode.
     * Uses the in-memory cache — no extra network request.
     * @param {number} id
     */
    openEdit(id) {
        this._editId = id;
        DomService.setText('userModalTitle', '✏️ Edit User');
        this._clearForm();

        // Password is optional on edit — show field but not required
        DomService.show('userPasswordGroup');
        this._setPasswordRequired(false);

        // Find user in cache
        const u = this._usersCache.find(x => Number(x.id) === id);
        if (!u) {
            ToastService.error('User data not found. Please reload the users list.');
            return;
        }

        DomService.setVal('userName',   u.name  || '');
        DomService.setVal('userEmail',  u.email || '');
        DomService.setVal('userRole',   u.role  || ROLES.VIEWER);
        DomService.setVal('userActive', u.is_active ? '1' : '0');
        // Leave password blank — only filled if admin wants to change it

        ModalService.open('userModal');
        document.getElementById('userName')?.focus();
    },


    // ── SAVE (add or edit) ────────────────────────────────────

    /** Collect form values, validate, and POST/PUT to the API. */
    async save() {
        const name      = DomService.val('userName');
        const email     = DomService.val('userEmail');
        const role      = DomService.val('userRole');
        const isActive  = DomService.val('userActive') === '1';
        const password  = DomService.rawVal('userPassword');   // raw — never trim

        const isNew = this._editId === null;

        // Client-side validation before hitting the API
        const check = ValidationService.user(name, email, password, isNew);
        if (!check.valid) {
            ToastService.error(check.error);
            return;
        }

        // Build payload — only include password if provided
        const payload = { name, email, role, is_active: isActive };
        if (password) payload.password = password;

        const url    = isNew ? '/admin/users' : '/admin/users/' + this._editId;
        const method = isNew ? 'post' : 'put';

        // Disable Save button while request is in flight
        const saveBtn = document.querySelector('#userModal .btn-primary');
        if (saveBtn) { saveBtn.disabled = true; saveBtn.textContent = '...'; }

        try {
            await ApiService[method](url, payload);
            ToastService.success(isNew ? '✅ User created successfully.' : '✅ User updated successfully.');
            ModalService.close('userModal');
            await this.load();   // refresh table
        } catch (err) {
            ToastService.error(err.message || 'Failed to save user. Please try again.');
        } finally {
            if (saveBtn) { saveBtn.disabled = false; saveBtn.textContent = 'Save'; }
        }
    },


    // ── TOGGLE STATUS ─────────────────────────────────────────

    /**
     * Toggle a user's active/blocked status.
     * Uses PATCH /api/admin/users/{id}/toggle — dedicated endpoint.
     * @param {number} id
     */
    async toggle(id) {
        const u = this._usersCache.find(x => Number(x.id) === id);
        const action = u?.is_active ? 'block' : 'activate';

        if (!confirm(`Are you sure you want to ${action} this user?`)) return;

        try {
            const res = await ApiService.patch('/admin/users/' + id + '/toggle');
            const newStatus = res?.is_active ? 'activated' : 'blocked';
            ToastService.success(`✅ User ${newStatus} successfully.`);
            await this.load();
        } catch (err) {
            ToastService.error(err.message || 'Failed to update user status.');
        }
    },


    // ── DELETE ────────────────────────────────────────────────

    /**
     * Delete a user after double confirmation.
     * @param {number} id
     */
    async destroy(id) {
        const u = this._usersCache.find(x => Number(x.id) === id);
        const name = u ? `"${u.name}"` : 'this user';

        if (!confirm(`Delete ${name}?\n\nThis action cannot be undone.`)) return;

        try {
            await ApiService.delete('/admin/users/' + id);
            ToastService.success('🗑️ User deleted successfully.');
            await this.load();
        } catch (err) {
            // Server may reject deleting self — surface that message
            ToastService.error(err.message || 'Failed to delete user.');
        }
    },


    // ── PRIVATE HELPERS ───────────────────────────────────────

    /** Reset all user form fields to defaults. */
    _clearForm() {
        DomService.setVal('userName',    '');
        DomService.setVal('userEmail',   '');
        DomService.setVal('userPassword','');
        DomService.setVal('userRole',    ROLES.VIEWER);
        DomService.setVal('userActive',  '1');
    },

    /** Toggle the HTML required attribute on the password input. */
    _setPasswordRequired(required) {
        const el = document.getElementById('userPassword');
        if (!el) return;
        if (required) {
            el.setAttribute('required', '');
            el.placeholder = '••••••••  (required)';
        } else {
            el.removeAttribute('required');
            el.placeholder = '••••••••  (leave blank to keep current)';
        }
    },
};

// Expose on window so onclick attributes in blade can reach it
window.UserService = UserService;


/* ════════════════════════════════════════════════════════════════
   § 12 — WINDOW-LEVEL BRIDGE FUNCTIONS
   The blade template's onclick attributes call these simple
   wrappers which delegate to the appropriate service.
   ════════════════════════════════════════════════════════════════ */

/** Called from: nav-records onclick */
window.loadRecords = () => RecordService.load();

/** Called from: nav-users onclick (also triggered from blade inline script) */
window.loadUsers = () => UserService.load();

/** Called from: NavService (blade inline script wraps this) */
window.setNav = (view) => NavService.switchTo(view);

/** Called from: #addRecordBtn onclick */
window.showAddModal = () => RecordService.openAdd();

/** Called from: #recordModal close button */
window.closeRecordModal = () => ModalService.close('recordModal');

/** Called from: Record modal Save button */
window.saveRecord = () => RecordService.save();

/** Called from: #addUserBtn onclick */
window.openAddUserModal = () => UserService.openAdd();

/** Called from: #userModal close button */
window.closeUserModal = () => ModalService.close('userModal');

/** Called from: User modal Save button */
window.saveUser = () => UserService.save();

/** Called from: sidebar logout button */
window.logout = async () => {
    try {
        await ApiService.post('/logout');
    } catch {
        // Logout even if request fails (e.g. token already expired)
    } finally {
        localStorage.removeItem(DASH_CONFIG.TOKEN_KEY);
        localStorage.removeItem(DASH_CONFIG.USER_KEY);
        window.location.href = DASH_CONFIG.LOGIN_URL;
    }
};

/** Called from: mobile hamburger button */
window.toggleSidebar = () => {
    document.getElementById('sidebar')?.classList.toggle('open');
};


/* ════════════════════════════════════════════════════════════════
   § 13 — ROLE-BASED UI SETUP
   Show/hide elements based on the stored user role.
   ════════════════════════════════════════════════════════════════ */

function applyRolePermissions() {

    // Sidebar user info
    const initials = (SESSION_USER.name || 'U')
        .split(' ')
        .map(w => w[0] || '')
        .join('')
        .toUpperCase()
        .slice(0, 2);

    DomService.setText('sidebarInitials', initials);
    DomService.setText('sidebarName',     SESSION_USER.name  || '');
    DomService.setText('sidebarRole',     SESSION_USER.role  || '');
    DomService.setText('topbarTitle',     'Dashboard');

    // Role-specific sections
    if (USER_ROLE === ROLES.ADMIN) {
        DomService.show('addRecordBtn');
        DomService.show('usersNavItem');
        DomService.show('adminInsightsSection');
        DomService.hide('insightsSection');
    } else if (USER_ROLE === ROLES.ANALYST) {
        DomService.hide('addRecordBtn');
        DomService.hide('usersNavItem');
        DomService.hide('adminInsightsSection');
        DomService.show('insightsSection');
    } else {
        // Viewer
        DomService.hide('addRecordBtn');
        DomService.hide('usersNavItem');
        DomService.hide('adminInsightsSection');
        DomService.hide('insightsSection');
    }
}


/* ════════════════════════════════════════════════════════════════
   § 14 — INITIALISATION
   Runs after the DOM is ready.
   ════════════════════════════════════════════════════════════════ */

window.addEventListener('DOMContentLoaded', async () => {

    // Set up modal overlay click-to-close
    ModalService.initOverlayClose();

    // Mobile hamburger visibility
    if (window.innerWidth <= 768) {
        const hamburger = document.getElementById('hamburger');
        if (hamburger) hamburger.style.display = 'block';
    }

    // Apply role permissions to UI
    applyRolePermissions();

    // Initial data load
    DomService.setGlobalLoading(true);
    try {
        // Load summary cards + records in parallel for fastest paint
        await Promise.all([
            DashboardService.loadSummary(),
            RecordService.load(),
        ]);
    } catch (err) {
        ToastService.error(err.message || 'Failed to load dashboard data.');
    } finally {
        DomService.setGlobalLoading(false);
    }
});

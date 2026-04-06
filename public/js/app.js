/**
 * ╔══════════════════════════════════════════════════════════════╗
 * ║  app.js  —  Authentication Logic                            ║
 * ║  Handles: login · register · token storage · redirects      ║
 * ╚══════════════════════════════════════════════════════════════╝
 *
 * Integrates with:
 *   login.blade.php    → #email #password #loginBtn #message
 *   register.blade.php → #regName #regEmail #regPassword
 *                        #regPasswordConfirmation #registerBtn #message
 */

'use strict';

/* ════════════════════════════════════════════════════════════════
   § 1 — CONSTANTS
   ════════════════════════════════════════════════════════════════ */

const BASE_URL = window.location.origin;

const AUTH_CONFIG = {
    TOKEN_KEY:    'fd_token',       // localStorage key — token
    USER_KEY:     'fd_user',        // localStorage key — user object
    LOGIN_URL:    '/',              // redirect when unauthenticated
    DASHBOARD_URL:'/dashboard',     // redirect after successful login
    API_LOGIN:    BASE_URL +'/api/login',
    API_REGISTER: BASE_URL + '/api/register',
    MSG_DURATION: 4500,             // ms before message auto-clears
};

const VALIDATION = {
    MIN_PASS:    6,
    MAX_PASS:    18,
    EMAIL_REGEX: /^[^\s@]+@[^\s@]+\.[^\s@]+$/,
};


/* ════════════════════════════════════════════════════════════════
   § 2 — AUTH GUARD  (runs immediately on page load)
   If the user already has a valid token + user object,
   redirect them away from login/register to the dashboard.
   Prevents infinite loops by checking current path first.
   ════════════════════════════════════════════════════════════════ */

(function authGuard() {
    const isAlreadyOnDashboard = window.location.pathname.startsWith('/dashboard');
    if (isAlreadyOnDashboard) return;   // nothing to do on dashboard pages

    const token = localStorage.getItem(AUTH_CONFIG.TOKEN_KEY);
    const user  = _safeParseUser();

    if (token && user && user.role) {
        // Valid session exists — skip the auth page
        window.location.replace(AUTH_CONFIG.DASHBOARD_URL);
    }
})();


/* ════════════════════════════════════════════════════════════════
   § 3 — PRIVATE UTILITIES
   ════════════════════════════════════════════════════════════════ */

/** Read trimmed value from an input by ID. */
function _val(id) {
    const el = document.getElementById(id);
    return el ? el.value.trim() : '';
}

/** Read raw (un-trimmed) value — always used for passwords. */
function _rawVal(id) {
    const el = document.getElementById(id);
    return el ? el.value : '';
}

/**
 * Display a status message inside #message safely.
 * Uses textContent only — zero XSS risk.
 * @param {string} text
 * @param {'error'|'success'} type
 */
function _showMessage(text, type) {
    const wrap = document.getElementById('message');
    if (!wrap) return;

    wrap.innerHTML = '';

    const el = document.createElement('div');
    el.className  = type + '-message';
    el.textContent = text;      // ← textContent, never innerHTML
    wrap.appendChild(el);

    // Auto-dismiss
    const t = setTimeout(() => {
        if (wrap.contains(el)) wrap.removeChild(el);
    }, AUTH_CONFIG.MSG_DURATION);

    // Store timer so it can be cancelled if a new message comes
    wrap._timer = t;
}

/**
 * Toggle loading state on a button.
 * @param {string}  btnId
 * @param {boolean} loading
 */
function _setLoading(btnId, loading) {
    const btn = document.getElementById(btnId);
    if (!btn) return;

    if (loading) {
        btn.dataset.orig = btn.textContent;
        btn.textContent  = '...';
        btn.disabled     = true;
        btn.style.opacity = '0.65';
    } else {
        btn.textContent  = btn.dataset.orig || btn.textContent;
        btn.disabled     = false;
        btn.style.opacity = '';
    }
}

/**
 * Safely parse the stored user JSON.
 * Returns null if absent, malformed, or missing required fields.
 */
function _safeParseUser() {
    try {
        const raw = localStorage.getItem(AUTH_CONFIG.USER_KEY);
        if (!raw) return null;
        const u = JSON.parse(raw);
        if (!u || typeof u !== 'object' || !u.id || !u.role) return null;
        return u;
    } catch {
        return null;
    }
}


/* ════════════════════════════════════════════════════════════════
   § 4 — VALIDATION SERVICE
   Pure functions — no side effects.
   Return { valid: boolean, error: string }
   ════════════════════════════════════════════════════════════════ */

const ValidationService = {

    /** Validate login form inputs. */
    login(email, password) {
        if (!email || !password)
            return { valid: false, error: 'Please enter your email and password.' };
        if (!VALIDATION.EMAIL_REGEX.test(email))
            return { valid: false, error: 'Please enter a valid email address.' };
        return { valid: true, error: '' };
    },

    /** Validate registration form inputs. */
    register(name, email, password, confirm) {
        if (!name || !email || !password || !confirm)
            return { valid: false, error: 'Please fill in all fields.' };
        if (name.length < 2)
            return { valid: false, error: 'Name must be at least 2 characters.' };
        if (!VALIDATION.EMAIL_REGEX.test(email))
            return { valid: false, error: 'Please enter a valid email address.' };
        if (password.length < VALIDATION.MIN_PASS)
            return { valid: false, error: `Password must be at least ${VALIDATION.MIN_PASS} characters.` };
        if (password.length > VALIDATION.MAX_PASS)
            return { valid: false, error: `Password must not exceed ${VALIDATION.MAX_PASS} characters.` };
        if (password !== confirm)
            return { valid: false, error: 'Passwords do not match.' };
        return { valid: true, error: '' };
    },
};


/* ════════════════════════════════════════════════════════════════
   § 5 — AUTH SERVICE
   Manages session persistence and API communication.
   ════════════════════════════════════════════════════════════════ */

const AuthService = {

    /**
     * Persist token + user to localStorage.
     * Token is never logged to console.
     */
    storeSession(token, user) {
        localStorage.setItem(AUTH_CONFIG.TOKEN_KEY, token);
        localStorage.setItem(AUTH_CONFIG.USER_KEY,  JSON.stringify(user));
    },

    /** Erase all session data. */
    clearSession() {
        localStorage.removeItem(AUTH_CONFIG.TOKEN_KEY);
        localStorage.removeItem(AUTH_CONFIG.USER_KEY);
    },

    /**
     * POST /api/login
     * @returns {{ ok: boolean, token?: string, user?: object, message?: string }}
     */
    
    async login(email, password) {
        const res  = await fetch('http://127.0.0.1:8000/api/login', {
            method:  'POST',
            headers: { 'Content-Type': 'application/json' },
            body:    JSON.stringify({ email, password }),
        });
        const data = await res.json();

        if (res.ok) return { ok: true, token: data.token, user: data.user };
        return { ok: false, message: data.message || 'Login failed. Please try again.' };
    },

    /**
     * POST /api/register
     * @returns {{ ok: boolean, message: string }}
     */
    async register(payload) {
        const res  = await fetch(AUTH_CONFIG.API_REGISTER, {
            method:  'POST',
            headers: { 'Content-Type': 'application/json' },
            body:    JSON.stringify(payload),
        });
        const data = await res.json();

        if (res.ok) return { ok: true, message: 'Registration successful! Redirecting to login…' };

        // Laravel validation errors arrive as data.errors (object → arrays)
        const msg = data.errors
            ? Object.values(data.errors).flat()[0]
            : (data.message || 'Registration failed. Please try again.');

        return { ok: false, message: msg };
    },
};


/* ════════════════════════════════════════════════════════════════
   § 6 — PUBLIC HANDLERS
   Exposed on window so Blade onclick attributes can reach them.
   ════════════════════════════════════════════════════════════════ */

/**
 * Handle login form submission.
 * Called from: login.blade.php → #loginBtn onclick & Enter keydown
 */
window.login = async function (event) {
    if (event) event.preventDefault();

    const email    = _val('email');
    const password = _rawVal('password');   // never trim passwords

    // Client-side validation first — avoid unnecessary API calls
    const check = ValidationService.login(email, password);
    if (!check.valid) {
        _showMessage(check.error, 'error');
        return;
    }

    _setLoading('loginBtn', true);

    try {
        const result = await AuthService.login(email, password);

        if (result.ok) {
            AuthService.storeSession(result.token, result.user);
            // Tiny delay ensures localStorage write completes before navigation
            setTimeout(() => { window.location.href = AUTH_CONFIG.DASHBOARD_URL; }, 80);
        } else {
            _showMessage(result.message, 'error');
        }
    } catch {
        _showMessage('Connection error. Please check your network and try again.', 'error');
    } finally {
        _setLoading('loginBtn', false);
    }
};


/**
 * Handle registration form submission.
 * Called from: register.blade.php → #registerBtn onclick & Enter keydown
 */
window.register = async function (event) {
    if (event) event.preventDefault();

    const name    = _val('regName');
    const email   = _val('regEmail');
    const pass    = _rawVal('regPassword');
    const confirm = _rawVal('regPasswordConfirmation');

    // Client-side validation
    const check = ValidationService.register(name, email, pass, confirm);
    if (!check.valid) {
        _showMessage(check.error, 'error');
        return;
    }

    _setLoading('registerBtn', true);

    try {
        const result = await AuthService.register({
            name,
            email,
            password:              pass,
            password_confirmation: confirm,
        });

        if (result.ok) {
            _showMessage(result.message, 'success');
            setTimeout(() => { window.location.href = AUTH_CONFIG.LOGIN_URL; }, 2300);
        } else {
            _showMessage(result.message, 'error');
        }
    } catch {
        _showMessage('Connection error. Please check your network and try again.', 'error');
    } finally {
        _setLoading('registerBtn', false);
    }
};

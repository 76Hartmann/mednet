const APP_BASE = '/mednet';
const API_ENTRY = `${APP_BASE}/api/index.php`;

function apiUrl(path, params = {}) {
    const url = new URL(API_ENTRY, window.location.origin);
    url.searchParams.set('path', path);
    Object.entries(params).forEach(([key, value]) => {
        if (value !== undefined && value !== null && value !== '') {
            url.searchParams.set(key, value);
        }
    });
    return url.toString();
}

async function apiFetch(path, options = {}) {
    const { method = 'GET', body = null, params = {} } = options;
    const fetchOptions = {
        method,
        headers: { 'Accept': 'application/json' }
    };
    if (body !== null) {
        fetchOptions.headers['Content-Type'] = 'application/json';
        fetchOptions.body = JSON.stringify(body);
    }

    const response = await fetch(apiUrl(path, params), fetchOptions);
    const data = await response.json().catch(() => ({}));
    if (!response.ok) {
        const message = data.error || data.detalle || `Error HTTP ${response.status}`;
        throw new Error(message);
    }
    return data;
}

function currentUser() {
    try {
        return JSON.parse(localStorage.getItem('mednet_user'));
    } catch (_) {
        return null;
    }
}

function requireLogin() {
    const user = currentUser();
    if (!user) {
        window.location.href = `${APP_BASE}/public/login.html`;
        return null;
    }
    return user;
}

function hasRole(role) {
    const user = currentUser();
    return !!user && Array.isArray(user.roles) && user.roles.includes(role);
}

function logout() {
    localStorage.removeItem('mednet_user');
    window.location.href = `${APP_BASE}/public/login.html`;
}

function renderNav(active = '') {
    const nav = document.getElementById('nav');
    if (!nav) return;
    const user = currentUser();
    nav.innerHTML = `
        <div class="navbar">
            <div class="brand">MedNet Salud</div>
            <div>
                <a class="${active === 'asignaturas' ? 'active' : ''}" href="${APP_BASE}/public/asignaturas.html">Asignaturas</a>
                <a class="${active === 'casos' ? 'active' : ''}" href="${APP_BASE}/public/casos.html">Casos clinicos</a>
                <a class="${active === 'usuarios' ? 'active' : ''}" href="${APP_BASE}/public/usuarios.html">Usuarios</a>
                ${user ? `<span class="small" style="color:#d1fae5;margin-left:14px;">${escapeHtml(user.nombre)} (${user.roles.join(', ')})</span>` : ''}
                ${user ? '<button onclick="logout()">Salir</button>' : ''}
            </div>
        </div>`;
}

function showMessage(targetId, message, type = 'notice') {
    const target = document.getElementById(targetId);
    if (!target) return;
    target.innerHTML = `<div class="${type}">${escapeHtml(message)}</div>`;
}

function clearMessage(targetId) {
    const target = document.getElementById(targetId);
    if (target) target.innerHTML = '';
}

function escapeHtml(value) {
    return String(value ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}

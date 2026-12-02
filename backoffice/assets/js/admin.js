/**
 * Tourisme Ivoire - Back Office JavaScript
 * Core functionality for admin interface
 */

const API_BASE = window.APP_CONFIG?.apiBase || 'http://localhost:8000';

// ========== API Client ==========
const AdminAPI = {
    getToken() { return localStorage.getItem('admin_token') || ''; },

    async request(endpoint, options = {}) {
        const url = API_BASE + endpoint;
        const headers = {
            'Content-Type': 'application/json',
            'Authorization': 'Bearer ' + this.getToken(),
            ...options.headers,
        };

        try {
            const res = await fetch(url, { ...options, headers });
            if (res.status === 401) {
                // Try refresh token
                const refreshed = await this.refreshToken();
                if (!refreshed) {
                    localStorage.clear();
                    window.location.href = '/backoffice/pages/login.php';
                    return null;
                }
                headers['Authorization'] = 'Bearer ' + this.getToken();
                const retryRes = await fetch(url, { ...options, headers });
                return await retryRes.json();
            }
            return await res.json();
        } catch (err) {
            console.error('API Error:', err);
            Toast.error('Erreur de connexion au serveur.');
            return null;
        }
    },

    async get(endpoint) { return this.request(endpoint); },
    async post(endpoint, data) { return this.request(endpoint, { method: 'POST', body: JSON.stringify(data) }); },
    async put(endpoint, data) { return this.request(endpoint, { method: 'PUT', body: JSON.stringify(data) }); },
    async del(endpoint) { return this.request(endpoint, { method: 'DELETE' }); },

    async upload(endpoint, formData) {
        const res = await fetch(API_BASE + endpoint, {
            method: 'POST',
            headers: { 'Authorization': 'Bearer ' + this.getToken() },
            body: formData,
        });
        return await res.json();
    },

    async refreshToken() {
        const refreshToken = localStorage.getItem('admin_refresh_token');
        if (!refreshToken) return false;
        try {
            const res = await fetch(API_BASE + '/api/v1/auth/refresh', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Authorization': 'Bearer ' + this.getToken() },
                body: JSON.stringify({ refresh_token: refreshToken }),
            });
            const data = await res.json();
            if (data.success && data.data?.token) {
                localStorage.setItem('admin_token', data.data.token);
                return true;
            }
        } catch (e) {}
        return false;
    }
};

// ========== Toast Notifications ==========
const Toast = {
    container: null,
    init() {
        if (!this.container) {
            this.container = document.createElement('div');
            this.container.className = 'toast-container';
            document.body.appendChild(this.container);
        }
    },
    show(message, type = 'info') {
        this.init();
        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        toast.textContent = message;
        this.container.appendChild(toast);
        setTimeout(() => { toast.style.opacity = '0'; setTimeout(() => toast.remove(), 300); }, 4000);
    },
    success(msg) { this.show(msg, 'success'); },
    error(msg) { this.show(msg, 'error'); },
    info(msg) { this.show(msg, 'info'); },
};

// ========== Confirm Dialog ==========
function confirmAction(message) {
    return new Promise(resolve => {
        if (confirm(message)) resolve(true);
        else resolve(false);
    });
}

// ========== Dark Mode ==========
function toggleDarkMode() {
    const html = document.documentElement;
    const current = html.getAttribute('data-theme');
    const newTheme = current === 'dark' ? 'light' : 'dark';
    html.setAttribute('data-theme', newTheme);
    localStorage.setItem('admin_theme', newTheme);
}

// ========== Sidebar ==========
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const isOpen = sidebar?.classList.toggle('open') ?? false;
    document.getElementById('sidebarOverlay')?.classList.toggle('visible', isOpen);
    document.getElementById('menuToggle')?.setAttribute('aria-expanded', String(isOpen));
}

function closeSidebar() {
    document.getElementById('sidebar')?.classList.remove('open');
    document.getElementById('sidebarOverlay')?.classList.remove('visible');
    document.getElementById('menuToggle')?.setAttribute('aria-expanded', 'false');
}

// ========== Status Badge ==========
function statusBadge(status) {
    const labels = {
        published: 'Publié', draft: 'Brouillon', scheduled: 'Programmé',
        archived: 'Archivé', unpublished: 'Dépublié', pending: 'En attente',
        validated: 'Validé'
    };
    return `<span class="badge badge-${status}">${labels[status] || status}</span>`;
}

function activeBadge(isActive) {
    return isActive ? '<span class="badge badge-active">Actif</span>' : '<span class="badge badge-inactive">Inactif</span>';
}

// ========== Pagination ==========
function renderPagination(containerId, currentPage, lastPage, onChange) {
    const container = document.getElementById(containerId);
    if (!container || lastPage <= 1) { if (container) container.innerHTML = ''; return; }
    let html = '<div class="pagination">';
    if (currentPage > 1) html += `<a href="#" onclick="${onChange}(${currentPage - 1}); return false;">«</a>`;
    for (let i = Math.max(1, currentPage - 2); i <= Math.min(lastPage, currentPage + 2); i++) {
        html += `<a href="#" class="${i === currentPage ? 'active' : ''}" onclick="${onChange}(${i}); return false;">${i}</a>`;
    }
    if (currentPage < lastPage) html += `<a href="#" onclick="${onChange}(${currentPage + 1}); return false;">»</a>`;
    html += '</div>';
    container.innerHTML = html;
}

// ========== Slug Generator ==========
function generateSlug(text) {
    return text.toLowerCase()
        .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-|-$/g, '');
}

// ========== File Upload Preview ==========
function previewImage(input, previewId) {
    const preview = document.getElementById(previewId);
    if (!preview) return;
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = (e) => { preview.src = e.target.result; preview.style.display = 'block'; };
        reader.readAsDataURL(input.files[0]);
    }
}

// ========== Initialize ==========
document.addEventListener('DOMContentLoaded', () => {
    // Load theme
    const savedTheme = localStorage.getItem('admin_theme');
    if (savedTheme) document.documentElement.setAttribute('data-theme', savedTheme);

    // Check auth
    if (!window.location.pathname.includes('login.php')) {
        const token = localStorage.getItem('admin_token');
        if (!token) window.location.href = '/backoffice/pages/login.php';
    }

    // Highlight active sidebar link
    const currentPath = window.location.pathname;
    document.querySelectorAll('.sidebar-nav a').forEach(link => {
        const linkPath = new URL(link.href, window.location.origin).pathname;
        const isCurrentPage = currentPath === linkPath;
        const isCurrentModule = linkPath.endsWith('/index.php')
            && currentPath.startsWith(linkPath.slice(0, -'index.php'.length));
        if (isCurrentPage || isCurrentModule) {
            link.classList.add('active');
            link.setAttribute('aria-current', 'page');
        }
    });

    document.getElementById('menuToggle')?.addEventListener('click', toggleSidebar);
    document.getElementById('sidebarClose')?.addEventListener('click', closeSidebar);
    document.getElementById('sidebarOverlay')?.addEventListener('click', closeSidebar);
    document.querySelectorAll('.sidebar-nav a').forEach(link => link.addEventListener('click', closeSidebar));
    window.addEventListener('resize', () => {
        if (window.innerWidth > 900) closeSidebar();
    });
});

// ========== Logout ==========
async function logout() {
    await AdminAPI.post('/api/v1/auth/logout', {});
    localStorage.clear();
    window.location.href = '/backoffice/pages/login.php';
}

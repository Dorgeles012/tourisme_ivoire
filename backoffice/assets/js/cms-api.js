(function (window) {
    'use strict';

    const cfg = window.CMS_CONFIG || {
        apiBaseUrl: '/api/v1',
        backofficeBaseUrl: '../..',
        csrfToken: '',
        accessToken: '',
        upload: { max_size: 10485760, allowed_types: ['jpg', 'jpeg', 'png', 'gif', 'webp', 'mp4', 'pdf'], image_max_width: 1920, image_max_height: 1080, image_quality: 82 }
    };

    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function slugify(value) {
        return String(value || '')
            .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
            .toLowerCase()
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-+|-+$/g, '');
    }

    function debounce(fn, wait = 250) {
        let timer;
        return function (...args) {
            clearTimeout(timer);
            timer = setTimeout(() => fn.apply(this, args), wait);
        };
    }

    function formatBytes(bytes) {
        const b = Number(bytes || 0);
        if (b < 1024) return b + ' o';
        if (b < 1048576) return (b / 1024).toFixed(1) + ' Ko';
        return (b / 1048576).toFixed(2) + ' Mo';
    }

    function formatDate(iso) {
        if (!iso) return '—';
        const d = new Date(iso);
        if (Number.isNaN(d.getTime())) return String(iso);
        return d.toLocaleDateString('fr-FR', { year: 'numeric', month: 'short', day: '2-digit', hour: '2-digit', minute: '2-digit' });
    }

    const CmsUI = {
        toast(message, type = 'info', duration = 3500) {
            const container = document.getElementById('cmsToastContainer');
            if (!container) return;
            const toast = document.createElement('div');
            toast.className = 'cms-toast cms-toast-' + type;
            toast.innerHTML = '<span>' + escapeHtml(message) + '</span><button type="button" style="background:none;border:none;color:#fff;cursor:pointer;font-size:16px">&times;</button>';
            toast.querySelector('button').onclick = () => toast.remove();
            container.appendChild(toast);
            if (duration > 0) {
                setTimeout(() => toast.remove(), duration);
            }
        },

        confirm(message, title = 'Confirmation') {
            return new Promise((resolve) => {
                const modal = document.getElementById('cmsConfirmModal');
                if (!modal) return resolve(window.confirm(message));
                document.getElementById('cmsConfirmTitle').textContent = title;
                document.getElementById('cmsConfirmMessage').innerHTML = '<p style="margin:0">' + escapeHtml(message) + '</p>';
                modal.hidden = false;
                const okBtn = document.getElementById('cmsConfirmBtn');
                const cleanup = (res) => {
                    modal.hidden = true;
                    okBtn.onclick = null;
                    resolve(res);
                };
                okBtn.onclick = () => cleanup(true);
                modal.querySelectorAll('[data-close-modal]').forEach((el) => {
                    el.onclick = () => cleanup(false);
                });
            });
        },

        openModal(id) {
            const m = document.getElementById(id);
            if (m) m.hidden = false;
        },

        closeModal(id) {
            const m = document.getElementById(id);
            if (m) m.hidden = true;
        },

        initTabs(root = document) {
            root.querySelectorAll('[data-cms-tabs]').forEach((tabGroup) => {
                const buttons = tabGroup.querySelectorAll('.cms-tab-btn');
                const targetWrap = tabGroup.dataset.cmsTabs ? document.querySelector(tabGroup.dataset.cmsTabs) : tabGroup.parentElement;
                buttons.forEach((btn) => {
                    btn.addEventListener('click', () => {
                        buttons.forEach((b) => b.classList.remove('is-active'));
                        btn.classList.add('is-active');
                        const target = btn.dataset.tab;
                        if (targetWrap) {
                            targetWrap.querySelectorAll('.cms-tab-panel').forEach((p) => {
                                p.classList.toggle('is-active', p.dataset.tabPanel === target);
                            });
                        }
                    });
                });
            });
        }
    };

    const CmsApi = {
        buildUrl(endpoint, params) {
            const base = endpoint.startsWith('http')
                ? endpoint
                : cfg.apiBaseUrl.replace(/\/+$/, '') + '/' + endpoint.replace(/^\/+/, '');
            if (!params || typeof params !== 'object') return base;
            const usp = new URLSearchParams();
            Object.entries(params).forEach(([k, v]) => {
                if (v !== undefined && v !== null && v !== '') usp.append(k, String(v));
            });
            const qs = usp.toString();
            return qs ? base + (base.includes('?') ? '&' : '?') + qs : base;
        },

        async request(method, endpoint, { params = null, body = null, isFormData = false } = {}) {
            const url = this.buildUrl(endpoint, params);
            const headers = { Accept: 'application/json' };
            if (cfg.accessToken) headers['Authorization'] = 'Bearer ' + cfg.accessToken;
            if (cfg.csrfToken) headers['X-CSRF-Token'] = cfg.csrfToken;
            if (!isFormData && body !== null) headers['Content-Type'] = 'application/json';

            const res = await fetch(url, {
                method: method.toUpperCase(),
                headers,
                credentials: 'include',
                body: body === null ? null : (isFormData ? body : JSON.stringify(body))
            });

            let json = null;
            const text = await res.text();
            try { json = text ? JSON.parse(text) : {}; } catch (_) { json = { message: text }; }

            if (!res.ok || (json && json.success === false)) {
                const msg = (json && (json.message || json.error)) || ('Erreur API (' + res.status + ')');
                const err = new Error(msg);
                err.status = res.status;
                err.payload = json;
                throw err;
            }
            return json;
        },

        extractList(res) {
            if (Array.isArray(res)) return res;
            if (res && Array.isArray(res.data)) return res.data;
            if (res && res.data && Array.isArray(res.data.items)) return res.data.items;
            if (res && res.data && Array.isArray(res.data.data)) return res.data.data;
            if (res && Array.isArray(res.items)) return res.items;
            return [];
        },

        extractItem(res) {
            if (!res) return null;
            if (res.data && !Array.isArray(res.data) && typeof res.data === 'object') {
                return res.data.item || res.data;
            }
            return res;
        },

        extractMeta(res) {
            return (res && (res.meta || (res.data && res.data.meta) || res.pagination)) || {};
        },

        get(endpoint, params) { return this.request('GET', endpoint, { params }); },
        post(endpoint, body) { return this.request('POST', endpoint, { body }); },
        put(endpoint, body) { return this.request('PUT', endpoint, { body }); },
        patch(endpoint, body) { return this.request('PATCH', endpoint, { body }); },
        delete(endpoint) { return this.request('DELETE', endpoint); },
        upload(endpoint, formData, onProgress) {
            return new Promise((resolve, reject) => {
                const xhr = new XMLHttpRequest();
                xhr.open('POST', this.buildUrl(endpoint), true);
                xhr.withCredentials = true;
                if (cfg.accessToken) xhr.setRequestHeader('Authorization', 'Bearer ' + cfg.accessToken);
                if (cfg.csrfToken) xhr.setRequestHeader('X-CSRF-Token', cfg.csrfToken);
                if (typeof onProgress === 'function') {
                    xhr.upload.onprogress = (e) => {
                        if (e.lengthComputable) onProgress(Math.round((e.loaded / e.total) * 100));
                    };
                }
                xhr.onload = () => {
                    let json = {};
                    try { json = JSON.parse(xhr.responseText || '{}'); } catch (_) {}
                    if (xhr.status >= 200 && xhr.status < 300 && json.success !== false) {
                        resolve(json);
                    } else {
                        reject(new Error(json.message || 'Échec upload (' + xhr.status + ')'));
                    }
                };
                xhr.onerror = () => reject(new Error('Erreur réseau pendant le téléversement'));
                xhr.send(formData);
            });
        }
    };

    document.addEventListener('DOMContentLoaded', () => {
        const sidebar = document.getElementById('cmsSidebar');
        const toggle = document.getElementById('cmsMenuToggle');
        const close = document.getElementById('cmsSidebarClose');
        if (toggle && sidebar) toggle.addEventListener('click', () => sidebar.classList.add('is-open'));
        if (close && sidebar) close.addEventListener('click', () => sidebar.classList.remove('is-open'));

        document.querySelectorAll('.cms-modal [data-close-modal]').forEach((el) => {
            el.addEventListener('click', () => {
                const modal = el.closest('.cms-modal');
                if (modal) modal.hidden = true;
            });
        });

        CmsUI.initTabs();
    });

    window.CmsApi = CmsApi;
    window.CmsUI = CmsUI;
    window.CmsHelpers = { escapeHtml, slugify, debounce, formatBytes, formatDate };
})(window);

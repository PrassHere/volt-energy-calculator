/**
 * Volt Energy Calculator - REST API Client
 * Menyediakan antarmuka JavaScript terpadu untuk berkomunikasi dengan REST API Volt Energy.
 */
(function (global) {
    'use strict';

    const VoltApi = {
        baseUrl: '/api',

        getToken() {
            return localStorage.getItem('volt_api_token') || null;
        },

        setToken(token) {
            if (token) {
                localStorage.setItem('volt_api_token', token);
            } else {
                localStorage.removeItem('volt_api_token');
            }
        },

        getCsrfToken() {
            const meta = document.querySelector('meta[name="csrf-token"]');
            return meta ? meta.getAttribute('content') : '';
        },

        async request(endpoint, options = {}) {
            const url = `${this.baseUrl}${endpoint.startsWith('/') ? endpoint : '/' + endpoint}`;
            const headers = {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                ...(options.headers || {})
            };

            const csrfToken = this.getCsrfToken();
            if (csrfToken) {
                headers['X-CSRF-TOKEN'] = csrfToken;
            }

            const token = this.getToken();
            if (token) {
                headers['Authorization'] = `Bearer ${token}`;
            }

            const config = {
                ...options,
                headers,
            };

            if (options.body && typeof options.body === 'object' && !(options.body instanceof FormData)) {
                config.body = JSON.stringify(options.body);
            }

            const response = await fetch(url, config);
            const contentType = response.headers.get('content-type') || '';
            const isJson = contentType.includes('application/json');

            const payload = isJson ? await response.json() : await response.text();

            if (!response.ok) {
                const error = new Error((payload && payload.pesan) || `HTTP Error ${response.status}`);
                error.status = response.status;
                error.data = payload;
                throw error;
            }

            return payload;
        },

        // --- Auth ---
        async login(email, password) {
            const res = await this.request('/login', {
                method: 'POST',
                body: { email, password }
            });
            if (res.data && res.data.token) {
                this.setToken(res.data.token);
            }
            return res;
        },

        async register(nama, email, password, password_confirmation) {
            const res = await this.request('/register', {
                method: 'POST',
                body: { nama, email, password, password_confirmation }
            });
            if (res.data && res.data.token) {
                this.setToken(res.data.token);
            }
            return res;
        },

        async logout() {
            try {
                return await this.request('/logout', { method: 'POST' });
            } finally {
                this.setToken(null);
            }
        },

        async me() {
            return this.request('/me');
        },

        // --- Dashboard & Analytics ---
        async getDashboard() {
            return this.request('/dashboard');
        },

        async getAnalytics() {
            return this.request('/analytics');
        },

        // --- Perangkat (CRUD) ---
        async getPerangkats() {
            return this.request('/perangkat');
        },

        async getPerangkat(id) {
            return this.request(`/perangkat/${id}`);
        },

        async tambahPerangkat(data) {
            return this.request('/perangkat', {
                method: 'POST',
                body: data
            });
        },

        async updatePerangkat(id, data) {
            return this.request(`/perangkat/${id}`, {
                method: 'PUT',
                body: data
            });
        },

        async hapusPerangkat(id) {
            return this.request(`/perangkat/${id}`, {
                method: 'DELETE'
            });
        },

        // --- Kalkulasi ---
        async hitungKalkulasi(data) {
            return this.request('/kalkulasi/hitung', {
                method: 'POST',
                body: data
            });
        },

        async simpanKalkulasi() {
            return this.request('/kalkulasi/simpan', {
                method: 'POST'
            });
        },

        // --- Riwayat & Rekapitulasi ---
        async getRiwayat(params = {}) {
            const query = new URLSearchParams(params).toString();
            return this.request(`/riwayat${query ? '?' + query : ''}`);
        },

        // --- Eco Tips (Publik & Pengguna) ---
        async getEcoTips(params = {}) {
            const query = new URLSearchParams(params).toString();
            return this.request(`/eco-tips${query ? '?' + query : ''}`);
        },

        // --- Admin (Kelola Tips) ---
        admin: {
            async getTips(params = {}) {
                const query = new URLSearchParams(params).toString();
                return VoltApi.request(`/admin/tips${query ? '?' + query : ''}`);
            },

            async getTip(id) {
                return VoltApi.request(`/admin/tips/${id}`);
            },

            async tambahTip(data) {
                return VoltApi.request('/admin/tips', {
                    method: 'POST',
                    body: data
                });
            },

            async updateTip(id, data) {
                return VoltApi.request(`/admin/tips/${id}`, {
                    method: 'PUT',
                    body: data
                });
            },

            async hapusTip(id) {
                return VoltApi.request(`/admin/tips/${id}`, {
                    method: 'DELETE'
                });
            }
        }
    };

    global.VoltApi = VoltApi;
})(typeof window !== 'undefined' ? window : this);

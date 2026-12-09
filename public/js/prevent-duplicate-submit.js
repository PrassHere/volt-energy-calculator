(function () {
    'use strict';

    function generateToken() {
        if (window.crypto && typeof window.crypto.randomUUID === 'function') {
            return window.crypto.randomUUID();
        }
        return Date.now().toString(36) + '-' + Math.random().toString(36).slice(2, 12);
    }

    function ensureSubmissionToken(form, forceNew) {
        let input = form.querySelector('input[name="_submission_token"]');
        if (!input) {
            input = document.createElement('input');
            input.type = 'hidden';
            input.name = '_submission_token';
            form.appendChild(input);
        }
        if (forceNew || !input.value) {
            input.value = generateToken();
        }
    }

    function resetFormState(form) {
        delete form.dataset.submitting;
        const buttons = form.querySelectorAll('button[type="submit"], input[type="submit"]');
        buttons.forEach(function (btn) {
            btn.disabled = false;
            btn.classList.remove('opacity-70', 'cursor-not-allowed');
            if (btn.dataset.originalHtml !== undefined) {
                btn.innerHTML = btn.dataset.originalHtml;
            }
            if (btn.dataset.originalValue !== undefined) {
                btn.value = btn.dataset.originalValue;
            }
        });
        ensureSubmissionToken(form, true);
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('form').forEach(function (form) {
            const method = (form.getAttribute('method') || 'GET').toUpperCase();
            if (method !== 'GET') {
                ensureSubmissionToken(form, false);
            }
        });
    });

    document.addEventListener('submit', function (e) {
        const form = e.target;
        if (!(form instanceof HTMLFormElement)) return;

        const method = (form.getAttribute('method') || 'GET').toUpperCase();
        if (method === 'GET' || e.defaultPrevented) return;

        if (form.dataset.submitting === 'true') {
            e.preventDefault();
            return;
        }

        ensureSubmissionToken(form, false);
        form.dataset.submitting = 'true';

        const buttons = form.querySelectorAll('button[type="submit"], input[type="submit"]');
        buttons.forEach(function (btn) {
            btn.disabled = true;
            btn.classList.add('opacity-70', 'cursor-not-allowed');
            if (btn.tagName === 'BUTTON') {
                if (btn.dataset.originalHtml === undefined) {
                    btn.dataset.originalHtml = btn.innerHTML;
                }
                btn.textContent = 'Memproses...';
            } else if (btn.tagName === 'INPUT') {
                if (btn.dataset.originalValue === undefined) {
                    btn.dataset.originalValue = btn.value;
                }
                btn.value = 'Memproses...';
            }
        });
    });

    window.addEventListener('pageshow', function (e) {
        if (!e.persisted) return;
        document.querySelectorAll('form').forEach(function (form) {
            const method = (form.getAttribute('method') || 'GET').toUpperCase();
            if (method !== 'GET') {
                resetFormState(form);
            }
        });
    });
})();

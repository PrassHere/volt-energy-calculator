(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        const btnOpen = document.getElementById('btnMobileNav');
        const btnClose = document.getElementById('btnCloseMobileNav');
        const sidebar = document.getElementById('sidebarNav');
        const backdrop = document.getElementById('mobileNavBackdrop');

        if (!sidebar) return;

        function openNav() {
            sidebar.classList.remove('-translate-x-full');
            sidebar.classList.add('translate-x-0');
            if (backdrop) {
                backdrop.classList.remove('hidden');
            }
            if (btnOpen) {
                btnOpen.setAttribute('aria-expanded', 'true');
            }
            document.body.classList.add('overflow-hidden', 'lg:overflow-auto');
        }

        function closeNav() {
            sidebar.classList.add('-translate-x-full');
            sidebar.classList.remove('translate-x-0');
            if (backdrop) {
                backdrop.classList.add('hidden');
            }
            if (btnOpen) {
                btnOpen.setAttribute('aria-expanded', 'false');
            }
            document.body.classList.remove('overflow-hidden', 'lg:overflow-auto');
        }

        if (btnOpen) {
            btnOpen.addEventListener('click', openNav);
        }
        if (btnClose) {
            btnClose.addEventListener('click', closeNav);
        }
        if (backdrop) {
            backdrop.addEventListener('click', closeNav);
        }

        sidebar.querySelectorAll('a').forEach(function (link) {
            link.addEventListener('click', function () {
                if (window.innerWidth < 1024) {
                    closeNav();
                }
            });
        });

        window.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                closeNav();
            }
        });
    });
})();


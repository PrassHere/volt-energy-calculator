document.addEventListener('DOMContentLoaded', function () {
    const modalDelete = document.getElementById('modalDeleteTip');
    const formDelete = document.getElementById('formDeleteTip');
    const titleTarget = document.getElementById('deleteTipTitle');
    const btnClose = document.getElementById('btnCloseDeleteTipModal');
    const btnCancel = document.getElementById('btnCancelDeleteTip');

    function hideDeleteModal() {
        if (modalDelete) {
            modalDelete.classList.add('hidden');
        }
    }

    if (btnClose) btnClose.addEventListener('click', hideDeleteModal);
    if (btnCancel) btnCancel.addEventListener('click', hideDeleteModal);

    document.querySelectorAll('.btn-delete-tip').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (!modalDelete || !formDelete) return;

            formDelete.action = this.dataset.action || '';
            if (titleTarget) {
                titleTarget.textContent = this.dataset.judul || 'tips ini';
            }

            modalDelete.classList.remove('hidden');
        });
    });

    window.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            hideDeleteModal();
        }
    });

    if (modalDelete) {
        modalDelete.addEventListener('click', function (e) {
            if (e.target === modalDelete) {
                hideDeleteModal();
            }
        });
    }
});

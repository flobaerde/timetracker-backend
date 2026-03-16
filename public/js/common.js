document.addEventListener('DOMContentLoaded', function() {
    // Globaler Handler für Bestätigungsdialoge bei Formularen
    document.querySelectorAll('form.confirm-delete').forEach(form => {
        form.addEventListener('submit', function(e) {
            const message = this.getAttribute('data-confirm-message') || 'Wirklich löschen?';
            if (!confirm(message)) {
                e.preventDefault();
            }
        });
    });

    // Globaler Handler für Bestätigungsdialoge bei Buttons (für externe Formulare)
    document.querySelectorAll('.btn-confirm-delete').forEach(button => {
        button.addEventListener('click', function(e) {
            const message = this.getAttribute('data-confirm-message') || 'Wirklich löschen?';
            if (!confirm(message)) {
                e.preventDefault();
            }
        });
    });

    // Export Modal Logic
    const exportLink = document.getElementById('export-link');
    const exportModal = document.getElementById('export-modal');
    if (exportLink && exportModal) {
        exportLink.addEventListener('click', function(e) {
            e.preventDefault();
            exportModal.style.display = 'block';
        });

        const closeElements = exportModal.querySelectorAll('.close-modal, .close-modal-btn');
        closeElements.forEach(el => {
            el.addEventListener('click', function() {
                exportModal.style.display = 'none';
            });
        });

        window.addEventListener('click', function(e) {
            if (e.target === exportModal) {
                exportModal.style.display = 'none';
            }
        });
        
        const exportForm = document.getElementById('export-form');
        if (exportForm) {
            exportForm.addEventListener('submit', function() {
                // Close modal after a short delay so the user sees something happened
                // but before the download starts and blocks the UI
                setTimeout(() => {
                    exportModal.style.display = 'none';
                }, 500);
            });
        }
    }

    // Auto-submit filter form on year change
    const filterYearSelect = document.getElementById('filter_year');
    const filterForm = document.getElementById('filterForm');
    if (filterYearSelect && filterForm) {
        filterYearSelect.addEventListener('change', function() {
            filterForm.submit();
        });
    }
});

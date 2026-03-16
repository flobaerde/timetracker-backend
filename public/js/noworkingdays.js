document.addEventListener('DOMContentLoaded', function() {
    const modal = document.getElementById('noWorkingDayModal');
    const deleteModal = document.getElementById('deleteConfirmModal');
    const btn = document.getElementById('openModalBtn');
    const span = document.getElementsByClassName('close-modal');
    const cancelDeleteBtn = document.getElementById('cancelDeleteBtn');
    const form = document.getElementById('noWorkingDayForm');
    const deleteForm = document.getElementById('deleteConfirmForm');
    const filterForm = document.getElementById('filterForm');
    const yearSelect = document.getElementById('filter_year');
    const holidaysToggle = document.getElementById('show_holidays_toggle');
    const modalError = document.getElementById('modalError');
    const modalTitle = document.getElementById('modalTitle');
    const editButtons = document.querySelectorAll('.edit-btn');
    const deleteButtons = document.querySelectorAll('.delete-btn');

    const startDateInput = document.getElementById('start_date');
    const endDateInput = document.getElementById('end_date');
    const typeSelect = document.getElementById('type');
    const dayIdInput = document.getElementById('day_id');

    if (btn) {
        btn.addEventListener('click', function() {
            if (modalError) modalError.style.display = 'none';
            if (modalTitle) modalTitle.textContent = 'Neuen Zeitraum erfassen';
            if (form) {
                form.action = '/noworkingdays';
                form.reset();
            }
            if (dayIdInput) dayIdInput.value = '';
            modal.style.display = "block";
        });
    }

    if (editButtons) {
        editButtons.forEach(button => {
            button.addEventListener('click', function() {
                const id = this.getAttribute('data-id');
                const start = this.getAttribute('data-start');
                const end = this.getAttribute('data-end');
                const type = this.getAttribute('data-type');

                if (modalError) modalError.style.display = 'none';
                if (modalTitle) modalTitle.textContent = 'Zeitraum bearbeiten';
                
                if (form) {
                    form.action = '/noworkingdays/' + id + '/update';
                }
                
                if (dayIdInput) dayIdInput.value = id;
                if (startDateInput) startDateInput.value = start;
                if (endDateInput) endDateInput.value = end;
                if (typeSelect) typeSelect.value = type;

                modal.style.display = "block";
            });
        });
    }

    if (deleteButtons) {
        deleteButtons.forEach(button => {
            button.addEventListener('click', function() {
                const id = this.getAttribute('data-id');
                if (deleteForm) {
                    deleteForm.action = '/noworkingdays/' + id + '/delete';
                }
                if (deleteModal) {
                    deleteModal.style.display = "block";
                }
            });
        });
    }

    if (span) {
        Array.from(span).forEach(s => {
            s.addEventListener('click', function() {
                if (modal) modal.style.display = "none";
                if (deleteModal) deleteModal.style.display = "none";
            });
        });
    }

    if (cancelDeleteBtn) {
        cancelDeleteBtn.addEventListener('click', function() {
            if (deleteModal) {
                deleteModal.style.display = "none";
            }
        });
    }

    window.addEventListener('click', function(event) {
        if (event.target == modal) {
            modal.style.display = "none";
        }
        if (event.target == deleteModal) {
            deleteModal.style.display = "none";
        }
    });

    if (form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(form);
            
            fetch(form.action, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            }).then(response => {
                return response.json().then(data => {
                    if (response.ok && data.success) {
                        modal.style.display = "none";
                        location.reload();
                    } else {
                        if (modalError) {
                            modalError.textContent = data.error || 'Fehler beim Speichern';
                            modalError.style.display = 'block';
                        } else {
                            alert(data.error || 'Fehler beim Speichern');
                        }
                    }
                });
            }).catch(error => {
                console.error('Error:', error);
                alert('Ein Fehler ist aufgetreten');
            });
        });
    }

    if (holidaysToggle && filterForm) {
        holidaysToggle.addEventListener('change', function() {
            filterForm.submit();
        });
    }
});

document.addEventListener('DOMContentLoaded', function() {
    const forgotPasswordForm = document.getElementById('forgot-password-form');
    const submitButton = document.getElementById('forgot-password-submit');

    if (forgotPasswordForm && submitButton) {
        forgotPasswordForm.addEventListener('submit', function() {
            submitButton.disabled = true;
            submitButton.innerText = 'Bitte warten...';
        });
    }
});

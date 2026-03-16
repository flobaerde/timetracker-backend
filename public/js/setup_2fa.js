document.addEventListener('DOMContentLoaded', function() {
    const inputs = document.querySelectorAll('.otp-input');
    const form = document.getElementById('otp-form');
    const fullCodeInput = document.getElementById('full-code');
    const copyBtn = document.getElementById('copy-btn');

    if (copyBtn) {
        copyBtn.addEventListener('click', function() {
            const secretContainer = document.getElementById('2fa-secret');
            if (!secretContainer) return;
            const secret = secretContainer.innerText;
            navigator.clipboard.writeText(secret).then(() => {
                const originalText = copyBtn.innerText;
                const originalBg = copyBtn.style.backgroundColor;
                
                copyBtn.innerText = 'Kopiert!';
                copyBtn.style.backgroundColor = 'var(--success-text)';
                copyBtn.style.color = 'white';
                
                setTimeout(() => {
                    copyBtn.innerText = originalText;
                    copyBtn.style.backgroundColor = originalBg;
                    copyBtn.style.color = '';
                }, 2000);
            }).catch(err => {
                console.error('Fehler beim Kopieren: ', err);
            });
        });
    }

    if (inputs.length > 0) {
        inputs.forEach((input, index) => {
            input.addEventListener('paste', function(e) {
                e.preventDefault();
                const data = e.clipboardData.getData('text').slice(0, 6);
                if (!/^\d+$/.test(data)) return;
                
                const chars = data.split('');
                chars.forEach((char, i) => {
                    if (inputs[i]) inputs[i].value = char;
                });
                
                if (chars.length === 6) {
                    submitForm();
                } else if (index + chars.length < inputs.length) {
                    inputs[index + chars.length].focus();
                }
            });

            input.addEventListener('input', function(e) {
                if (this.value.length > 1) {
                    this.value = this.value.slice(0, 1);
                }
                
                if (this.value.length === 1 && index < inputs.length - 1) {
                    inputs[index + 1].focus();
                }
                checkCompletion();
            });

            input.addEventListener('keydown', function(e) {
                if (e.key === 'Backspace' && this.value.length === 0 && index > 0) {
                    inputs[index - 1].focus();
                }
            });
        });
    }

    function checkCompletion() {
        const code = Array.from(inputs).map(i => i.value).join('');
        if (code.length === 6) {
            submitForm();
        }
    }

    function submitForm() {
        const code = Array.from(inputs).map(i => i.value).join('');
        fullCodeInput.value = code;
        if (form) {
            form.submit();
        }
    }
});

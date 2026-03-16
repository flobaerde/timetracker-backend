<div class="card">
    <div class="text-center">
        <h3>Zwei-Faktor-Authentifizierung</h3>
        <p>Bitte geben Sie den 6-stelligen Code aus Ihrer Authenticator-App ein.</p>
        <?php if (isset($error)): ?>
            <div class="flash flash-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <form action="/weblogin/2fa" method="post" id="otp-form" class="auth-form-mt2">
            <input type="hidden" name="code" id="full-code">
            <div>
                <div class="otp-input-container">
                    <input type="text" class="otp-input" maxlength="1" inputmode="numeric" pattern="[0-9]*" autofocus>
                    <input type="text" class="otp-input" maxlength="1" inputmode="numeric" pattern="[0-9]*">
                    <input type="text" class="otp-input" maxlength="1" inputmode="numeric" pattern="[0-9]*">
                    <input type="text" class="otp-input" maxlength="1" inputmode="numeric" pattern="[0-9]*">
                    <input type="text" class="otp-input" maxlength="1" inputmode="numeric" pattern="[0-9]*">
                    <input type="text" class="otp-input" maxlength="1" inputmode="numeric" pattern="[0-9]*">
                </div>
            </div>
            <button type="submit">Verifizieren</button>
        </form>
        <script src="/js/setup_2fa.js"></script>
    </div>
    <div class="auth-success-actions">
        <p><small><a href="/logout">Abbrechen und zurück zum Login</a></small></p>
    </div>
</div>

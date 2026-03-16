<div class="card">
    <h3>Anmelden</h3>
    <?php if (isset($error)): ?>
        <div class="flash flash-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <form action="/weblogin" method="post">
        <div>
            <label for="username">Benutzername oder E-Mail</label>
            <input type="text" id="username" name="username" required autofocus placeholder="Ihr Benutzername oder Ihre E-Mail-Adresse">
        </div>
        <div>
            <label for="password">Passwort</label>
            <input type="password" id="password" name="password" required placeholder="Ihr Passwort">
        </div>
        <button type="submit">Anmelden</button>
    </form>
    <?php if ($allow_password_reset ?? false): ?>
        <p class="auth-footer">
            <a href="/forgot-password">Passwort vergessen?</a>
        </p>
    <?php endif; ?>
    <?php if ($allow_registration ?? false): ?>
        <p class="auth-footer">
            Noch kein Konto? <a href="/register">Jetzt registrieren.</a>
        </p>
    <?php endif; ?>
</div>

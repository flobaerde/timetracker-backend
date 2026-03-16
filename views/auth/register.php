<div class="card">
    <h1>Registrierung</h1>
    <?php if (isset($error)): ?>
        <div class="flash flash-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if (isset($success)): ?>
        <div class="flash flash-success"><?= htmlspecialchars($success) ?></div>
        <div class="auth-success-actions"><a href="/weblogin" class="button">Zum Login</a></div>
    <?php else: ?>
        <form action="/register" method="post">
            <div class="grid-2col">
                <div>
                    <label for="first_name">Vorname</label>
                    <input type="text" id="first_name" name="first_name">
                </div>
                <div>
                    <label for="last_name">Nachname</label>
                    <input type="text" id="last_name" name="last_name">
                </div>
            </div>
            <div>
                <label for="username">Benutzername *</label>
                <input type="text" id="username" name="username" required>
            </div>
            <div>
                <label for="email">E-Mail Adresse *</label>
                <input type="email" id="email" name="email" required>
            </div>
            <p class="auth-notice">
                Nach der Registrierung muss Ihr Konto erst von einem Administrator freigegeben werden,
                bevor Sie sich anmelden und Ihr Passwort festlegen können.
            </p>
            <button type="submit">Jetzt registrieren</button>
        </form>
    <?php endif; ?>
    <?php if (!isset($success)): ?>
        <div class="auth-success-actions">
            <p><small><a href="/weblogin">Bereits registriert? Hier anmelden.</a></small></p>
        </div>
    <?php endif; ?>
</div>

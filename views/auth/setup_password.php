<div class="card">
    <h1>Passwort festlegen</h1>
    <?php if (isset($error)): ?>
        <div class="flash flash-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    
    <form action="/setup-password" method="post">
        <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
        <div>
            <label for="password">Neues Passwort</label>
            <input type="password" id="password" name="password" required autofocus>
        </div>
        <div>
            <label for="confirm_password">Passwort bestätigen</label>
            <input type="password" id="confirm_password" name="confirm_password" required>
        </div>
        <button type="submit">Passwort speichern</button>
    </form>
</div>

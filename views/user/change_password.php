<?php if (isset($success)): ?>
    <div class="flash flash-success"><?= htmlspecialchars($success) ?></div>
<?php endif; ?>

<?php if (isset($error)): ?>
    <div class="flash flash-error"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="card">
    <h3>Passwort ändern</h3>
    <form method="post" action="/profile/password">
        <div>
            <label for="current_password">Aktuelles Passwort</label>
            <input type="password" id="current_password" name="current_password" required placeholder="Ihr aktuelles Passwort">
        </div>
        <div>
            <label for="new_password">Neues Passwort</label>
            <input type="password" id="new_password" name="new_password" required placeholder="Ihr neues Passwort">
        </div>
        <div>
            <label for="confirm_password">Passwort wiederholen</label>
            <input type="password" id="confirm_password" name="confirm_password" required placeholder="Neues Passwort bestätigen">
        </div>
        <button type="submit">Passwort speichern</button>
    </form>
</div>
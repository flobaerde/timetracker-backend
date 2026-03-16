<?php
/** @var string $token */
/** @var string|null $error */
?>
<h1 class="auth-header">Neues Passwort vergeben</h1>
<div class="card">
    <h3>Passwort zurücksetzen</h3>
    
    <?php if (isset($error)): ?>
        <div class="flash flash-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form action="/reset-password" method="post">
        <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
        
        <div>
            <label for="password">Neues Passwort</label>
            <input type="password" id="password" name="password" required autofocus placeholder="Ihr neues Passwort">
        </div>
        
        <div>
            <label for="password_confirm">Passwort bestätigen</label>
            <input type="password" id="password_confirm" name="password_confirm" required placeholder="Neues Passwort bestätigen">
        </div>
        
        <button type="submit">Passwort speichern</button>
    </form>
    
    <p class="auth-footer">
        <a href="/weblogin">Zurück zum Login</a>
    </p>
</div>

<?php
/** @var string|null $error */
?>
<h1 class="auth-header">Passwort vergessen</h1>
<div class="card">
    <h3>Passwort zurücksetzen</h3>
    <p>Geben Sie Ihren Benutzernamen oder Ihre E-Mail-Adresse ein. Wir senden Ihnen einen Link zum Zurücksetzen des Passworts zu, sofern eine E-Mail-Adresse hinterlegt ist.</p>
    
    <?php if (isset($error)): ?>
        <div class="flash flash-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form action="/forgot-password" method="post" id="forgot-password-form">
        <div>
            <label for="username">Benutzername oder E-Mail</label>
            <input type="text" id="username" name="username" required autofocus placeholder="Ihr Benutzername oder Ihre E-Mail-Adresse">
        </div>
        <button type="submit" id="forgot-password-submit">Passwort zurücksenden</button>
    </form>
    
    <p class="auth-footer">
        <a href="/weblogin">Zurück zum Login</a>
    </p>
</div>

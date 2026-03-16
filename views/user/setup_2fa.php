<?php
/**
 * @var array $user
 * @var string $secret
 * @var string $qrCodeBase64
 */
?>

<?php if (isset($error)): ?>
    <div class="flash flash-error"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="card">
    <div class="text-center">
    <h3>Zwei-Faktor-Authentifizierung</h3>
    
    <?php if ($user['two_factor_enabled']): ?>
        <p class="flash flash-success">
            ✓ Die Zwei-Faktor-Authentifizierung ist aktuell <strong>aktiviert</strong>.
        </p>
        <p>Ihr Konto ist durch einen zusätzlichen Sicherheitscode geschützt.</p>
        
        <form method="post" action="/profile/2fa/toggle" class="auth-form-mt2">
            <button type="submit" class="btn-danger">2FA Deaktivieren</button>
        </form>
    <?php else: ?>
        <p>Scannen Sie den folgenden QR-Code mit Ihrer Authenticator-App (z.B. Google Authenticator, Authy, Microsoft Authenticator).</p>
        
        <div class="qr-code-container">
            <div class="qr-code-wrapper">
                <img src="<?= $qrCodeBase64 ?>" 
                     alt="QR Code" class="qr-code-img">
            </div>
            <div class="secret-container">
                <span class="secret-text" id="2fa-secret"><?= htmlspecialchars($secret) ?></span>
                <button type="button" class="copy-btn" id="copy-btn">Kopieren</button>
            </div>
        </div>

        <script src="/js/setup_2fa.js"></script>
        
        <form method="post" action="/profile/2fa/confirm" id="otp-form">
            <input type="hidden" name="code" id="full-code">
            <div>
                <label class="otp-confirm-label">Bestätigungscode aus der App</label>
                <div class="otp-input-container">
                    <input type="text" class="otp-input" maxlength="1" inputmode="numeric" pattern="[0-9]*" autofocus>
                    <input type="text" class="otp-input" maxlength="1" inputmode="numeric" pattern="[0-9]*">
                    <input type="text" class="otp-input" maxlength="1" inputmode="numeric" pattern="[0-9]*">
                    <input type="text" class="otp-input" maxlength="1" inputmode="numeric" pattern="[0-9]*">
                    <input type="text" class="otp-input" maxlength="1" inputmode="numeric" pattern="[0-9]*">
                    <input type="text" class="otp-input" maxlength="1" inputmode="numeric" pattern="[0-9]*">
                </div>
            </div>
        </form>

    <?php endif; ?>
    
    </div>
</div>

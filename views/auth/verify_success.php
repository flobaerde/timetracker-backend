<div class="card">
    <h1>E-Mail Bestätigung</h1>
    <div class="flash flash-success">
        <?= htmlspecialchars($message) ?>
    </div>
    <div class="auth-form-mt2 text-center">
        <p>
            Vielen Dank für die Bestätigung Ihrer E-Mail-Adresse.
            Wie geht es nun weiter?
        </p>
        <ul class="auth-verify-list">
            <li>Ein Administrator wurde über Ihre Registrierung informiert.</li>
            <li>Sobald Ihr Konto geprüft und freigegeben wurde, erhalten Sie eine weitere E-Mail.</li>
            <li>In dieser E-Mail finden Sie einen Link, um Ihr Passwort festzulegen.</li>
        </ul>
        <div class="auth-btn-container">
            <a href="/weblogin" class="auth-btn-inline">Zurück zum Login</a>
        </div>
    </div>
</div>

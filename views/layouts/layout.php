<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title ?? 'Arbeitszeiterfassung') ?></title>
    <link rel="stylesheet" href="/css/style.css">
    <link rel="stylesheet" href="/css/cropper.min.css">
    <script src="/js/jquery.min.js"></script>
    <script src="/js/common.js"></script>
    <script src="/js/auth.js"></script>
    <script src="/js/cropper.min.js"></script>
    <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="/favicon-16x16.png">
    <link rel="manifest" href="/site.webmanifest">
</head>
<?php
/**
 * @var string $content
 * @var string|null $title
 */
?>
<body>
<header>
    <div class="container">
        <div class="header-left">
            <a href="/dashboard" class="logo">Zeiterfassung</a>
            <?php if (isset($_SESSION['user_id'])): ?>
                <nav class="main-navigation">
                    <ul class="nav-menu">
                        <li><a href="/dashboard">Meine Arbeitszeiten</a></li>
                        <li><a href="/noworkingdays">Meine arbeitsfreien Tage</a></li>
                        <li><a href="#" id="export-link">Export</a></li>
                        <?php if ($_SESSION['role'] === 'admin' || $_SESSION['role'] === 'superadmin'): ?>
                            <li><a href="/admin/users">Benutzerverwaltung</a></li>
                        <?php endif; ?>
                    </ul>
                </nav>
            <?php endif; ?>
        </div>
        <nav class="nav-links">
            <?php if (isset($_SESSION['user_id'])): ?>
                <div class="user-info">
                    <?php if (!empty($_SESSION['avatar_path'])): ?>
                        <img src="/media/<?= htmlspecialchars($_SESSION['avatar_path']) ?>"
                             alt="Avatar">
                    <?php endif; ?>
                    <span class="user-name">
                        <?php
                        $displayName = $_SESSION['username'];
                        if (!empty($_SESSION['first_name']) || !empty($_SESSION['last_name'])) {
                            $displayName = trim(($_SESSION['first_name'] ?? '') . ' ' . ($_SESSION['last_name'] ?? ''));
                        } elseif (empty($displayName) && !empty($_SESSION['email'])) {
                            $displayName = $_SESSION['email'];
                        }
                        echo htmlspecialchars($displayName);
                        ?> ▼
                    </span>
                    <div class="dropdown">
                        <div class="dropdown-content">
                            <a href="/profile">Profil bearbeiten</a>
                            <a href="/profile/2fa">2FA Sicherheit</a>
                            <a href="/profile/password">Passwort ändern</a>
                            <a href="/logout">Logout</a>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <a href="/weblogin">Login</a>
                <?php if ($allow_registration ?? false): ?>
                    <a href="/register">Registrieren</a>
                <?php endif; ?>
            <?php endif; ?>
        </nav>
    </div>
</header>

<main>
    <div class="container">
        <div class="main-content">
            <?= $content ?>
        </div>
    </div>
</main>

<footer class="footer">
    <div class="container">
        &copy; <?= date('Y') ?> Florian Barthel. Alle Rechte vorbehalten.
    </div>
</footer>

<!-- Export Modal -->
<div id="export-modal" class="modal">
    <div class="modal-content">
        <span class="close-modal">&times;</span>
        <h2>Arbeitszeiten exportieren</h2>
        <form id="export-form" action="/export" method="GET">
            <div class="form-group">
                <label for="start_date">Startdatum:</label>
                <input type="date" id="start_date" name="start_date" value="<?= date('Y-01-01') ?>" required>
            </div>
            <div class="form-group">
                <label for="end_date">Enddatum:</label>
                <input type="date" id="end_date" name="end_date" value="<?= date('Y-m-d') ?>" required>
            </div>
            <div class="modal-buttons">
                <button type="submit" class="btn btn-primary">Exportieren</button>
                <button type="button" class="btn btn-secondary close-modal-btn">Abbrechen</button>
            </div>
        </form>
    </div>
</div>

</body>
</html>

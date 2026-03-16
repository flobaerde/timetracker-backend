# Arbeitszeiterfassung Backend
Dieses PHP-basierte Backend dient als zentrale Schnittstelle für die Arbeitszeiterfassung. Es bietet eine RESTful API für mobile Apps (wie die [Android-App](https://github.com/flobaerde/timetracker-android)) sowie ein Web-Dashboard zur Verwaltung und Auswertung der Arbeitszeiten.

## 🚀 Funktionen
- **Arbeitszeiterfassung**: API-Endpunkte zum Starten, Stoppen und Verwalten von Arbeitsschichten.
- **Pausenmanagement**: Detaillierte Erfassung von Pausen innerhalb der Arbeitszeit.
- **Standortverwaltung**: Zuordnung von Arbeitszeiten zu verschiedenen Standorten.
- **Benutzerverwaltung**: Registrierung, Profilverwaltung und Admin-Bereich zur Benutzerfreischaltung.
- **Sicherheit**:
    - Token-basierte Authentifizierung (JWT) für die API.
    - Zwei-Faktor-Authentifizierung (2FA) via App (TOTP).
    - Passwort-Reset-Funktion und E-Mail-Verifizierung.
- **Web-Dashboard**: Übersicht über erfasste Zeiten, Verwaltung von arbeitsfreien Tagen und Datenexport.
- **Datenexport**: Export von Arbeitszeitdaten für die Weiterverarbeitung.

## 🛠 Technischer Stack
- **Programmiersprache**: [PHP 8.1+](https://www.php.net/)
- **Architektur**: MVC (Model-View-Controller) mit einem benutzerdefinierten Router.
- **Authentifizierung**: [Firebase PHP-JWT](https://github.com/firebase/php-jwt) für sichere API-Zugriffe.
- **Sicherheit**: [OTPHP](https://github.com/Spomky-Labs/otphp) für 2FA und [BaconQRCode](https://github.com/Bacon/BaconQrCode) zur Generierung von Setup-Codes.
- **E-Mail-Versand**: [PHPMailer](https://github.com/PHPMailer/PHPMailer) für Systembenachrichtigungen und Passwort-Resets.
- **Datenbank**: MySQL/MariaDB (Migrationen im Ordner `__SQL__` verfügbar).
- **API-Dokumentation**: OpenAPI 3.0 Spezifikation (`openapi.yaml`).

## 🔄 API-Schnittstellen (Auszug)
Die Kommunikation erfolgt über eine REST-API unter `/api/`:

### Authentifizierung
- `POST /api/login`: Anmeldung und Erhalt der JWT-Tokens.
- `POST /api/refresh`: Erneuerung des Access-Tokens mittels Refresh-Token.
- `POST /api/logout`: Beenden der Sitzung.

### Arbeitszeiten & Pausen
- `GET /api/worktimes`: Abrufen der eigenen Arbeitszeiten.
- `POST /api/worktimes`: Starten einer neuen Schicht.
- `PATCH /api/worktimes/{id}`: Aktualisieren oder Stoppen einer Schicht.
- `GET /api/pauses`: Übersicht der erfassten Pausen.
- `POST /api/pauses`: Starten/Erfassen einer Pause.

### Stammdaten
- `GET /api/locations`: Liste der verfügbaren Standorte.
- `GET /api/users`: Informationen zum aktuellen Benutzerprofil.

## 📄 Lizenz
Dieses Projekt steht unter der [MIT-Lizenz](LICENSE).

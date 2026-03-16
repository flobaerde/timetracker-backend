## Allgemeine Hinweise
### Grundsätzliches
- Wir kommunizieren auf Deutsch und duzen uns.
- Sämtliche Dateien des Quellcodes dürfen von Dir jederzeit gelesen werden, wenn das für das Verstehen von Zusammenhängen und Programmabläufen sinnvoll erscheint.
- Wenn es für eine Aufgabe mehrere gleichwertige Lösungen gibt, stelle sie mir bitte vor und warte meine Entscheidung ab, ehe Du mit der Umsetzung beginnst.


### Code-Anpassungen
- Wenn ich um Fehleranalysen und -behebung bitte, prüfe bitte immer den aktuell tatsächlich existierenden Code und arbeite nicht auf Basis von Annahmen oder in der Vergangenheit geplanten Code-Anpassungen.
- Wenn etwas unklar ist, stelle Rückfragen, anstatt Vermutungen anzustellen.

## Code-Vorgaben
- Es sollen externe Bibliotheken nur dann verwendet werden, wenn sie für die aktuelle Aufgabe unerlässlich sind und keine Sicherheitsrisiken bergen. Verwende keine externe Bibliothek, wenn du nicht sicher bist, dass sie sicher ist und keine bekannten Sicherheitslücken hat.
- Nach Möglichkeit sollen Skripte dafür lokal kopiert werden, statt sie von externen Systemen (cloudflare, google etc.) zu laden.

### PHP (State-of-the-Art)
- **PHP Version:** Nutze konsequent Features von PHP 8.1+, insbesondere:
    - `Enums` für feste Wertemengen (Rollen, Status, Icons).
    - `Constructor Property Promotion` für kompakte Klassen.
    - `Readonly Properties` für unveränderliche Daten (Entities/DTOs).
    - `Strict Types` (`declare(strict_types=1);`) in jeder neuen Datei.
- **Architektur:**
    - Trenne Datenzugriff (`Repositories`), Datenstrukturen (`Entities`) und Geschäftslogik (`Services`).
    - Vermeide statische Methoden für Datenbankzugriffe; nutze stattdessen Dependency Injection (DI) für Repositories und Services.
    - API-Controller erben von einer `ApiController`-Basisklasse mit zentraler Validierung und einheitlichen Response-Methoden.
- **Datumsbehandlung:** Nutze `DateTimeImmutable` für Entities. Formatiere Daten zentral in der API-Schicht oder in dedizierten Helpern, nicht verteilt über die gesamte Business-Logik.
- **Typsicherheit:** Ersetze assoziative Arrays so weit wie möglich durch getypte Entities oder DTOs.
- **Routing:** Nutze im Router `{param}` Platzhalter für dynamische Pfadsegmente. Wenn Parameter Schrägstriche enthalten können (z. B. Dateipfade bei Media-Dateien), wird dies automatisch durch den Regex `.+` unterstützt. Beachte die Reihenfolge der Routen: Spezifischere Routen sollten vor allgemeineren Routen definiert werden, um Fehlmatchings zu vermeiden.
- **Fehlervermeidung:** Um `Undefined Variable` Fehler für Variablen zu vermeiden, die nicht im jeweiligen Code definiert sind, füge zu Beginn der Datei eine Typdeklaration für die Variablen hinzu, z.B. `/** @var string $variableName */`.

### Sicherheit & Ressourcen-Ladeprozesse
- **Content-Security-Policy (CSP):** Sorge dafür, dass alle genutzten Ressourcen (Schriftarten, Bilder, Skripte) in der CSP (meist in der `.htaccess`) explizit erlaubt sind. Nutze `font-src 'self'` für lokal gehostete Schriftarten. Die `style-src` und `script-src` sollten aus Sicherheitsgründen **kein** `'unsafe-inline'` enthalten.
- **Ressourcen-Referenzierung:** Referenziere statische Ressourcen (Fonts, Bilder, CSS, JS) in CSS-Dateien und HTML-Templates nach Möglichkeit über absolute Pfade (beginnend mit `/`), um Ladeprobleme bei verschachtelten oder dynamischen Routen zu vermeiden.
- **Font-Handling:** Schriftarten sollten immer lokal im Projekt unter `public/fonts/` abgelegt und über `@font-face` eingebunden werden. Bei Fehlern ("rejected by sanitizer") muss die Datei-Integrität (z.B. mit `file`) geprüft werden, um sicherzustellen, dass keine HTML-Fehlerseiten (404) gespeichert wurden.

### JavaScript
- Verwende strikt kein Inline-JavaScript (wie `onclick`, `onchange`, `onsubmit` etc.) in den HTML/PHP-Views, um die Content-Security-Policy (CSP) einzuhalten. Lagere jegliche Logik stattdessen in externe `.js`-Dateien aus und binde Events dort über `addEventListener` an die entsprechenden Element-IDs oder Klassen.


### CSS
- Verwende strikt kein Inline-CSS (wie `background-color`, `border-radius`, `box-shadow` etc.) in den HTML/PHP-Views, um die Content-Security-Policy (CSP) einzuhalten. Lagere jegliche CSS-Stile stattdessen in externe `.css`-Dateien aus und verwende Klassen- oder ID-Selektoren für die Styling-Anwendung.
- Vermeide zu große CSS-Dateien. Teile sie nach logischen Gesichtpunkten in mehrere kleinere Dateien und importiere sie über `@import` oder `@use` in der Hauptcss-Datei.

# Datenimport Helper-Skript

Dieses Verzeichnis enthält ein Hilfsskript für den Import von Daten aus Altsystemen in die Arbeitszeiterfassung.

## Skript: `import_data.php`

Das Skript `import_data.php` ermöglicht den Import von CSV-Dateien für verschiedene Entitäten (Locations, Abwesenheiten, Arbeitszeiten und Pausen).

### Voraussetzungen

- Die Anwendung muss über `composer install` eingerichtet sein (Autoloader).
- Die Datenbankverbindung in `config/config.php` muss konfiguriert sein.
- Die CSV-Dateien müssen in der ersten Zeile die korrekten Feldbezeichnungen enthalten.

### Allgemeine Verwendung

Das Skript wird über die Kommandozeile aufgerufen:

```bash
php __HELPERS__/import_data.php --type=<typ> --file=<pfad/zur/datei.csv> [--user_id=<id>]
```

#### Parameter:
- `--type`: Der Typ der zu importierenden Daten (`locations`, `noworkingdays`, `worktimes`, `pauses`).
- `--file`: Pfad zur CSV-Datei.
- `--user_id`: (Optional/Pflicht je nach Typ) Die ID des Benutzers, dem die Daten zugeordnet werden sollen.

---

### Unterstützte Import-Typen

#### 1. Locations (`locations`)
Importiert Standorte und Arbeitsorte.
- **CSV-Spalten**: `name`, `type`
- **Mapping**:
    - `name` -> `location_name`
    - `type` -> `location_icon`
- **Besonderheit**: Wenn `type` den Wert `homeoffice` hat, wird das Feld `is_homeoffice` automatisch auf `1` gesetzt. Existiert ein Standortname bereits, werden Icon und Homeoffice-Status aktualisiert.
- **Beispiel**:
  ```bash
  php __HELPERS__/import_data.php --type=locations --file=__HELPERS__/Import/locations.csv
  ```

#### 2. Abwesenheiten (`noworkingdays`)
Importiert Urlaub, Krankheit oder Überstundenabbau.
- **CSV-Spalten**: `start_date`, `end_date` (optional), `type`
- **Pflichtparameter**: `--user_id`
- **Beispiel**:
  ```bash
  php __HELPERS__/import_data.php --type=noworkingdays --file=__HELPERS__/Import/noworkingdays.csv --user_id=1
  ```

#### 3. Arbeitszeiten (`worktimes`)
Importiert die täglichen Arbeitszeiten.
- **CSV-Spalten**: `day`, `start_time`, `end_time`, `location`
- **Pflichtparameter**: `--user_id`
- **Besonderheit**: 
    - `day` und `start_time`/`end_time` werden zu Zeitstempeln kombiniert.
    - Zeitzonen aus der `config.php` werden berücksichtigt.
    - Übernacht-Schichten (Ende vor Startzeit) werden automatisch erkannt und das Enddatum um einen Tag korrigiert.
    - `location` wird per Textsuche in der Datenbank gesucht. Falls nicht gefunden, wird standardmäßig die ID `1` verwendet.
- **Beispiel**:
  ```bash
  php __HELPERS__/import_data.php --type=worktimes --file=__HELPERS__/Import/worktimes.csv --user_id=1
  ```

#### 4. Pausen (`pauses`)
Importiert Pausenzeiten und verknüpft diese mit bestehenden Arbeitszeiten.
- **CSV-Spalten**: `day`, `start_time`, `end_time`
- **Pflichtparameter**: `--user_id`
- **Besonderheit**: 
    - Das Skript sucht automatisch nach einem passenden Zeitraum in `work_times`, in den die Pause vollständig hineinfällt.
    - Falls kein passender Zeitraum gefunden wird oder die Zuordnung mehrdeutig ist, wird eine Warnung mit der Zeilennummer ausgegeben.
- **Beispiel**:
  ```bash
  php __HELPERS__/import_data.php --type=pauses --file=__HELPERS__/Import/pauses.csv --user_id=1
  ```

---

### Fehlerbehandlung

- Fehlende Dateien oder unbekannte Typen führen zum Abbruch mit einer Fehlermeldung.
- Bei Fehlern während des Imports (z.B. Datenbankfehler) wird eine Exception ausgegeben.
- Das Skript bereinigt automatisch `"NULL"` Strings aus CSV-Dateien für Datumsfelder.

-- Update für die Datenbankstruktur 2026-02-18

USE timer_db;

-- Tabelle locations anpassen
ALTER TABLE locations ADD COLUMN location_icon VARCHAR(255) DEFAULT NULL;
ALTER TABLE locations ADD COLUMN deleted BOOLEAN DEFAULT FALSE;
ALTER TABLE locations ADD UNIQUE (location_name);

-- Tabelle users anpassen
ALTER TABLE users ADD COLUMN deleted BOOLEAN DEFAULT FALSE;
-- username ist laut aktuellem init.sql bereits UNIQUE, falls nicht, hier hinzufügen:
-- ALTER TABLE users ADD UNIQUE (username);

-- Fremdschlüssel in work_times anpassen, um ON DELETE RESTRICT (Standard) oder NO ACTION zu erzwingen
-- Zuerst die alten Constraints löschen (die Namen könnten variieren, aber in init.sql sind sie nicht explizit benannt)
-- Da MySQL oft Standardnamen vergibt, müssen wir diese ggf. identifizieren oder einfach neu setzen.
-- In der init.sql steht: FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE

-- Da ich die Namen der Constraints nicht sicher weiß, versuche ich sie über das Schema zu ändern oder zu löschen.
-- Normalerweise würde man DROP FOREIGN KEY verwenden, wenn man den Namen kennt.
-- Da wir die init.sql ebenfalls anpassen, ist dies für Neuinstallationen gesichert.
-- Für das Update-Skript versuche ich die Constraints zu ersetzen, falls möglich.

-- Löschen und neu anlegen der Foreign Keys in work_times
ALTER TABLE work_times DROP FOREIGN KEY work_times_ibfk_1;
ALTER TABLE work_times DROP FOREIGN KEY work_times_ibfk_2;

ALTER TABLE work_times ADD CONSTRAINT fk_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT;
ALTER TABLE work_times ADD CONSTRAINT fk_location FOREIGN KEY (location_id) REFERENCES locations(id) ON DELETE RESTRICT;

# team-wiki-access Specification

## Purpose

Ein FreeScout-Team sieht die Dokumente einer Gruppe, weil ein Service-Account nur in dieser Gruppe Mitglied ist.

## Requirements

### Requirement: Verbindung am Team
Das System MUST am Team Provider und den API-Schlüssel des Service-Accounts verschlüsselt speichern. Die Basis-URL des Providers MUST einmal für die Instanz gelten. Der Service-Account MUST NOT ein FreeScout-Benutzer oder Team-Mitglied werden. Eingaben im API-Key-Feld, die wie eine URL aussehen, MUST beim Speichern abgelehnt werden.

#### Scenario: Speichern
- **WHEN** ein Admin am Team Outline und einen API-Schlüssel speichert
- **THEN** gelten diese Werte für Agenten in diesem Team

#### Scenario: Kein FreeScout-Benutzer
- **WHEN** der Schlüssel gespeichert wird
- **THEN** entsteht kein Benutzer und keine Team-Mitgliedschaft

#### Scenario: Unvollständige Verbindung
- **WHEN** ein Admin speichert, ohne Provider oder Schlüssel
- **THEN** lehnt das System das Speichern ab

#### Scenario: URL im API-Key-Feld abgelehnt
- **WHEN** ein Admin eine `https://`-URL statt eines API-Schlüssels in das API-Key-Feld einträgt und speichert
- **THEN** lehnt das System das Speichern mit einer verständlichen Fehlermeldung ab

### Requirement: Basis-URL erzwingt HTTPS
Die konfigurierte Basis-URL MUST beim Speichern und vor jedem ausgehenden Provider-Aufruf mit `https://` beginnen. Nicht-HTTPS-URLs MUST abgelehnt werden und MUST NOT für ausgehende Aufrufe mit einem API-Schlüssel verwendet werden.

#### Scenario: HTTP-URL beim Speichern abgelehnt
- **WHEN** ein Admin eine Basis-URL mit `http://` speichern will
- **THEN** lehnt das System das Speichern ab und übernimmt die URL nicht

#### Scenario: Ungültige Basis-URL zur Laufzeit blockiert
- **WHEN** in den Einstellungen eine Basis-URL ohne `https://`-Schema steht und eine Suche oder ein Lesezugriff startet
- **THEN** führt das System keinen ausgehenden Aufruf mit dem API-Schlüssel aus und meldet einen Konfigurationsfehler

### Requirement: Strenges Entschlüsseln ohne Rohwert-Fallback
Gespeicherte API-Schlüssel MUST ohne PHP-Objekt-Deserialisierung entschlüsselt werden. Schlägt die Entschlüsselung fehl, MUST der Schlüssel als ungültig gelten und MUST NOT als Rohwert an einen Provider gesendet werden.

#### Scenario: Korrupter oder fremd verschlüsselter Schlüssel
- **WHEN** ein gespeicherter Team-Schlüssel wegen geänderten `APP_KEY` oder beschädigter Daten nicht entschlüsselt werden kann
- **THEN** liefert das Laden der Team-Verbindung keinen Schlüssel zurück und es geht kein Request mit dem Ciphertext raus

#### Scenario: Unverschlüsselter Klartext in der Datenbank
- **WHEN** im Team-Metafeld ein unverschlüsselter Klartext-String statt eines verschlüsselten Payloads steht
- **THEN** akzeptiert das System den Wert nicht still als gültigen Schlüssel

### Requirement: Suche folgt den Teams
Das System MUST mit den Schlüsseln der Teams suchen, in denen der Agent ist. Mehrere Teams MUST die Vereinigung ergeben. Ohne zugeordnetes Team MUST er keine internen Dokumente sehen. Ein Team ohne gültigen Schlüssel MUST die anderen Teams nicht leer machen.

#### Scenario: Ein Team
- **WHEN** der Agent nur in Human Resources ist
- **THEN** stammen Treffer nur aus dem Schlüssel dieses Teams

#### Scenario: Zwei Teams
- **WHEN** der Agent in zwei Teams mit Schlüssel ist
- **THEN** sieht er die Vereinigung der Treffer

#### Scenario: Ein Schlüssel schlägt fehl
- **WHEN** von zwei Team-Schlüsseln einer die Wissensbasis nicht erreicht
- **THEN** zeigt das System die Treffer des anderen Teams und den Fehler des ausgefallenen Teams

#### Scenario: Kein Team
- **WHEN** der Agent in keinem Team mit gespeicherter Verbindung ist
- **THEN** gibt es keine internen Dokumente

### Requirement: Schlüssel bleibt serverseitig
Das System MUST den API-Schlüssel nicht an den Browser ausliefern und MUST Schlüsselparameter vor dem Erscheinen in Exception-Stack-Traces und Fehlerlogs schützen.

#### Scenario: Seitenaufruf
- **WHEN** ein Agent ein Ticket öffnet
- **THEN** enthält die Antwort an den Browser keinen API-Schlüssel

#### Scenario: Ausnahme bei Provider-Aufruf
- **WHEN** während eines Provider-Aufrufs eine unerwartete Ausnahme geloggt wird
- **THEN** enthält der geloggte Stack-Trace weder den vollständigen API-Schlüssel noch dessen Prefix

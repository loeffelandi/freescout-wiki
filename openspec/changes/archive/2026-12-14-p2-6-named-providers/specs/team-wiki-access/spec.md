# Spec Delta

## MODIFIED Requirements

### Requirement: Verbindung am Team
Das System MUST am Team einen Verweis auf einen angelegten Provider-Eintrag und den API-Schlüssel des Service-Accounts verschlüsselt speichern. Die Base-URL MUST aus dem gewählten Provider-Eintrag kommen und MUST NOT als globale Instanz-URL für alle Teams gelten. Der Service-Account MUST NOT ein FreeScout-Benutzer oder Team-Mitglied werden. Eingaben im API-Key-Feld, die wie eine URL aussehen, MUST beim Speichern abgelehnt werden.

#### Scenario: Speichern
- **WHEN** ein Admin am Team einen angelegten Provider-Eintrag und einen API-Schlüssel speichert
- **THEN** gelten Eintrag (Typ + Base-URL) und Schlüssel für Agenten in diesem Team

#### Scenario: Kein FreeScout-Benutzer
- **WHEN** der Schlüssel gespeichert wird
- **THEN** entsteht kein Benutzer und keine Team-Mitgliedschaft

#### Scenario: Unvollständige Verbindung
- **WHEN** ein Admin speichert, ohne Provider-Eintrag oder Schlüssel
- **THEN** lehnt das System das Speichern ab

#### Scenario: URL im API-Key-Feld abgelehnt
- **WHEN** ein Admin eine `https://`-URL statt eines API-Schlüssels in das API-Key-Feld einträgt und speichert
- **THEN** lehnt das System das Speichern mit einer verständlichen Fehlermeldung ab

#### Scenario: Unbekannter Eintrag abgelehnt
- **WHEN** ein Admin eine ID speichert, die keinem Provider-Eintrag entspricht
- **THEN** lehnt das System das Speichern ab

### Requirement: Basis-URL erzwingt HTTPS
Die Base-URL eines Provider-Eintrags MUST beim Speichern des Eintrags und vor jedem ausgehenden Provider-Aufruf mit `https://` beginnen. Nicht-HTTPS-URLs MUST abgelehnt werden und MUST NOT für ausgehende Aufrufe mit einem API-Schlüssel verwendet werden.

#### Scenario: HTTP-URL beim Speichern abgelehnt
- **WHEN** ein Admin eine Base-URL mit `http://` am Provider-Eintrag speichern will
- **THEN** lehnt das System das Speichern ab und übernimmt die URL nicht

#### Scenario: Ungültige Basis-URL zur Laufzeit blockiert
- **WHEN** am gewählten Provider-Eintrag eine Base-URL ohne `https://`-Schema steht und eine Suche oder ein Lesezugriff startet
- **THEN** führt das System keinen ausgehenden Aufruf mit dem API-Schlüssel aus und meldet einen Konfigurationsfehler

## ADDED Requirements

### Requirement: Team wählt nur angelegte Provider
Die Team-UI MUST nur Provider-Einträge anbieten, die in den Wiki-Einstellungen existieren. Das System MUST NOT den reinen Registry-Typ ohne Eintrag als alleinige Team-Auswahl anbieten.

#### Scenario: Kein Eintrag angelegt
- **WHEN** noch kein Provider-Eintrag existiert
- **THEN** kann das Team keine gültige Wiki-Verbindung speichern und die UI weist darauf hin

#### Scenario: Auswahl zeigt Namen
- **WHEN** zwei Einträge angelegt sind
- **THEN** sieht der Admin deren Anzeigenamen (nicht nur den Roh-Typ) in der Team-Auswahl

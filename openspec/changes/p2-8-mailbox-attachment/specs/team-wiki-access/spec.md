# Spec Delta

## ADDED Requirements

### Requirement: Team-UI nur mit aktivem Teams-Modul
Die Team-Liste, „Team hinzufügen“ und das Team-Modal MUST nur erscheinen, wenn das FreeScout-Teams-Modul aktiv ist. Fehlt das Modul oder ist es aus, MUST der Team-Block vollständig fehlen und MUST NOT als leere Zeile stehen bleiben. Team-AJAX und Team-Laufzeit MUST dann ebenfalls keine Team-Verbindungen liefern.

#### Scenario: Teams-Modul aktiv
- **WHEN** das Teams-Modul aktiv ist und Provider-Einträge existieren
- **THEN** zeigt die Provider-Karte die Team-Liste und „Team hinzufügen“

#### Scenario: Teams-Modul fehlt oder aus
- **WHEN** das Teams-Modul fehlt oder deaktiviert ist
- **THEN** zeigt die Provider-Karte keine Team-Liste und keinen Team-Button, und es gibt keine Team-Wiki-Treffer

### Requirement: Team bleibt agentenweit neben Postfach
Eine gespeicherte Team-Verbindung MUST auf jedem Ticket gelten, das der Agent sehen darf, unabhängig davon, ob das Ticket-Postfach eine eigene Verbindung hat. Das System MUST die Team-Verbindung NOT unterdrücken, nur weil dasselbe Ticket auch einen Postfach-Schlüssel hat.

#### Scenario: Team und Postfach am selben Provider
- **WHEN** ein Agent in einem Team mit Wiki-Schlüssel ist und das Ticket-Postfach denselben Provider-Eintrag mit eigenem Schlüssel hat
- **THEN** bleiben Team-Zugang und Postfach-Zugang beide gültig

#### Scenario: Anderes Postfach ohne Anhang
- **WHEN** derselbe Agent ein Ticket in einem Postfach ohne eigene Wiki-Verbindung öffnet
- **THEN** gelten nur die Team-Schlüssel dieses Agenten

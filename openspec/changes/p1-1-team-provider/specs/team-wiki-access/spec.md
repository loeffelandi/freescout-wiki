# Spec Delta

## Purpose

Ein FreeScout-Team sieht die Dokumente einer Gruppe, weil ein Service-Account nur in dieser Gruppe Mitglied ist.

## ADDED Requirements

### Requirement: Verbindung am Team
Das System MUST am Team Provider, Gruppe und den API-Schlüssel des Service-Accounts speichern. Die Basis-URL des Providers MUST einmal für die Instanz gelten. Der Service-Account MUST NOT ein FreeScout-Benutzer oder Team-Mitglied werden.

#### Scenario: Speichern
- **WHEN** ein Admin am Team Outline, die Gruppe HR und einen API-Schlüssel speichert
- **THEN** gelten diese Werte für Agenten in diesem Team

#### Scenario: Kein FreeScout-Benutzer
- **WHEN** der Schlüssel gespeichert wird
- **THEN** entsteht kein Benutzer und keine Team-Mitgliedschaft

#### Scenario: Unvollständige Verbindung
- **WHEN** ein Admin speichert, ohne Provider, Gruppe oder Schlüssel
- **THEN** lehnt das System das Speichern ab

### Requirement: Admin-Schlüssel listet nur Gruppen
Das System MUST den Admin-Schlüssel nur für die Gruppenliste benutzen. Er MUST NOT suchen, lesen, anlegen oder teilen.

#### Scenario: Admin ohne Team
- **WHEN** ein Admin die Verbindung einträgt und in keinem zugeordneten Team ist
- **THEN** sieht er keine Dokumentinhalte

#### Scenario: Gruppe aus der Liste
- **WHEN** der Admin die Gruppe wählt
- **THEN** stammen die Einträge aus der Gruppenliste des Admin-Schlüssels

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
Das System MUST den API-Schlüssel nicht an den Browser ausliefern.

#### Scenario: Seitenaufruf
- **WHEN** ein Agent ein Ticket öffnet
- **THEN** enthält die Antwort an den Browser keinen API-Schlüssel

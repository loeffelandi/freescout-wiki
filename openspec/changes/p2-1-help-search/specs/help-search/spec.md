# Spec Delta

## Purpose

Vor einem Ticket kann jemand die Hilfe-Sammlung durchsuchen. Interne Dokumente der Teams erscheinen dort nicht.

## ADDED Requirements

### Requirement: Eigene Hilfe-Verbindung
Das System MUST eine Hilfe-Verbindung getrennt von den Team-Schlüsseln speichern. Sie MUST aus Provider, Hilfe-Sammlung und einem Schlüssel bestehen, der nur diese Sammlung sehen darf. Fehlt sie, MUST die Suche vor dem Ticket ausbleiben.

#### Scenario: Gespeichert
- **WHEN** ein Admin Provider, Hilfe-Sammlung und Schlüssel speichert
- **THEN** benutzt die Suche vor dem Ticket nur diese Verbindung

#### Scenario: Nicht eingerichtet
- **WHEN** keine Hilfe-Verbindung gespeichert ist
- **THEN** gibt es keine Suche vor dem Ticket und die Sidebar am Ticket bleibt

### Requirement: Nur die Hilfe-Sammlung
Die Suche vor dem Ticket MUST nur Dokumente der Hilfe-Sammlung liefern. Sie MUST NOT die Schlüssel der Teams benutzen. Ein Treffer MUST Titel und Ausschnitt zeigen und die interne Dokument-URL MUST NOT enthalten.

#### Scenario: Internes Dokument
- **WHEN** ein passendes Dokument nur über einen Team-Schlüssel sichtbar ist
- **THEN** erscheint es in der Suche vor dem Ticket nicht

#### Scenario: Treffer
- **WHEN** die Hilfe-Sammlung einen passenden Artikel hat
- **THEN** zeigt die Suche Titel und Ausschnitt ohne interne Dokument-URL

### Requirement: Nichts anlegen und nichts senden
Die Suche vor dem Ticket MUST keinen Share anlegen, keinen Entwurf anlegen und keine Mail versenden. Öffnet jemand danach ein Ticket, MUST die Team-Suche aus `ticket-wiki-panel` davon unabhängig bleiben.

#### Scenario: Nur lesen
- **WHEN** jemand die Hilfe durchsucht
- **THEN** entsteht kein Share, kein Entwurf und keine Mail

#### Scenario: Danach ein Ticket
- **WHEN** nach der Hilfe-Suche ein Ticket geöffnet wird
- **THEN** sucht die Sidebar weiter mit den Team-Schlüsseln

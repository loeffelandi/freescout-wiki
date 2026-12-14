# Spec Delta

## Purpose

Am Ticket findet und liest der Agent Wiki-Dokumente seiner Teams und kann sie am Ticket behalten.

## ADDED Requirements

### Requirement: Suche beim Maileingang
Das System MUST beim Speichern einer Kundenmail je Team mit Schlüssel, dessen Mitglied das Ticket sehen darf, einmal suchen und die Treffer diesem Team speichern. Dieselbe Mail MUST dasselbe Team nicht ein zweites Mal suchen. Die Anfrage MUST aus Betreff und wenigen Wörtern dieser Mail bestehen. Signatur und zitierte Historie MUST NOT darin stehen. Ohne Mailtext MUST nur der Betreff gesucht werden. Treffer MUST Titel, Sammlung und Ausschnitt enthalten.

#### Scenario: Mail kommt an
- **WHEN** eine Kundenmail in einem Ticket gespeichert wird, das ein Mitglied eines Teams mit Schlüssel sehen darf
- **THEN** sind die Treffer dieses Teams gespeichert, bevor ein Agent das Ticket öffnet

#### Scenario: Dieselbe Mail noch einmal
- **WHEN** dieselbe Kundenmail für dasselbe Team erneut verarbeitet wird
- **THEN** gibt es nur eine Suche

#### Scenario: Nur Betreff
- **WHEN** die Kundenmail keinen Text hat
- **THEN** sucht das System nur mit dem Betreff

#### Scenario: Nichts gefunden
- **WHEN** die Suche keine Treffer hat
- **THEN** ist das gespeichert und die Sidebar sagt das und bleibt bedienbar

### Requirement: Öffnen zeigt den Stand und lädt nach
Das System MUST am Ticket eine Sidebar zeigen. Beim Öffnen MUST sie sofort die gespeicherten Treffer der Teams dieses Agenten zeigen. Dieselbe Suche MUST im Hintergrund laufen. Unveränderte Treffer MUST die Liste stehen lassen. Geänderte Treffer MUST die Liste danach ersetzen. Fehlt ein gespeicherter Stand, MUST die Sidebar bedienbar bleiben, bis die Suche zurück ist. Eine eigene Eingabe im Suchfeld MUST diese Aktualisierung nicht ersetzen.

#### Scenario: Stand liegt schon
- **WHEN** ein Agent das Ticket öffnet und für seine Teams Treffer gespeichert sind
- **THEN** sieht er diese Treffer sofort

#### Scenario: Hintergrund findet dasselbe
- **WHEN** die Suche im Hintergrund dieselben Treffer liefert
- **THEN** bleibt die sichtbare Liste unverändert

#### Scenario: Hintergrund findet etwas anderes
- **WHEN** die Suche im Hintergrund andere Treffer liefert
- **THEN** ersetzt die Sidebar die Liste danach

#### Scenario: Noch nichts gespeichert
- **WHEN** ein Agent das Ticket öffnet, bevor die Suche zum Maileingang fertig ist
- **THEN** bleibt die Sidebar bedienbar und zeigt die Treffer, sobald sie da sind

#### Scenario: Agent sucht selbst
- **WHEN** der Agent im Suchfeld einen eigenen Begriff eingegeben hat und die Hintergrundsuche zurückkommt
- **THEN** bleibt seine Trefferliste stehen

### Requirement: Suchfeld
Das System MUST ein Suchfeld anbieten. Die Eingabe MUST die bisherige Trefferliste ersetzen. Eine leere Eingabe MUST wieder die gespeicherten Treffer aus Betreff und letzter Mail zeigen.

#### Scenario: Eigener Begriff
- **WHEN** der Agent einen Begriff eingibt
- **THEN** zeigt die Sidebar nur die Treffer dieses Begriffs

#### Scenario: Feld leeren
- **WHEN** der Agent die Eingabe löscht
- **THEN** zeigt die Sidebar wieder die Treffer aus Betreff und letzter Mail

### Requirement: Lesen im Modal
Das System MUST den Artikeltext im Wiki-Modal zeigen (öffnet aus Sidebar oder Trefferliste). Es MUST den Agenten dafür nicht auf die interne Dokument-URL schicken. Schlägt das Lesen fehl, MUST der übrige Treffer stehen bleiben. Ein Klick auf den Treffer-Kasten MUST den Artikel öffnen; Aktionsbuttons am Treffer MUST davon ausgenommen bleiben.

#### Scenario: Text holen
- **WHEN** der Agent einen Treffer zum Lesen wählt
- **THEN** erscheint der Text im Modal und keine Login-Seite der Wissensbasis

#### Scenario: Lesen schlägt fehl
- **WHEN** der Provider den Text nicht liefert
- **THEN** bleibt der Treffer sichtbar und der Reader nennt den Fehler

#### Scenario: Ganzer Treffer klickbar
- **WHEN** der Agent neben Titel oder Ausschnitt auf den Treffer-Kasten klickt
- **THEN** öffnet sich derselbe Reader wie beim Titel

### Requirement: Verknüpfung nur am Ticket
Das System MUST eine Verknüpfung nur am Ticket speichern. Dieselbe Verknüpfung ein zweites Mal MUST den vorhandenen Eintrag behalten. Lösen MUST nur diesen Eintrag entfernen. Die Wissensbasis MUST unverändert bleiben.

#### Scenario: Verknüpfen
- **WHEN** der Agent einen Treffer verknüpft
- **THEN** zeigt das Ticket den Artikel, bis die Verknüpfung gelöst wird

#### Scenario: Doppelt verknüpfen
- **WHEN** der Agent denselben Artikel noch einmal verknüpft
- **THEN** gibt es weiterhin einen Eintrag

#### Scenario: Lösen
- **WHEN** der Agent die Verknüpfung löst
- **THEN** verschwindet sie am Ticket und das Dokument bleibt wie es war

### Requirement: Interne Notiz
Das System MUST auf Wunsch den Titel in eine interne Notiz schreiben. Die Notiz MUST NOT an den Kunden gehen und MUST NOT die interne Dokument-URL enthalten.

#### Scenario: Notiz
- **WHEN** der Agent für einen Treffer eine interne Notiz anlegt
- **THEN** enthält die Notiz den Titel, der Kunde erhält keine Mail, und die Notiz enthält keine interne Dokument-URL

### Requirement: Fremdes Ticket
Das System MUST die Sidebar nur zeigen, wenn der Agent das Ticket sehen darf.

#### Scenario: Kein Zugriff auf die Mailbox
- **WHEN** ein Agent die Sidebar eines Tickets abruft, das er nicht sehen darf
- **THEN** liefert das System keine Treffer und keine Dokumenttexte
